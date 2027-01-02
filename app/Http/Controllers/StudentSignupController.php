<?php

namespace App\Http\Controllers;

use App\Models\FinancialPlan;
use App\Models\Payment;
use App\Models\ProfessionalStudent;
use App\Models\StudentPlan;
use App\Models\StudentPlanChange;
use App\Models\User;
use App\Rules\Cpf;
use App\Services\ApexPay\AsaasGateway;
use App\Services\ApexPay\GatewayException;
use App\Services\ApexPay\PaymentGateway;
use App\Support\CardSubscriptions;
use App\Support\SignupWhatsapp;
use App\Support\StudentBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Link de cadastro do personal: o aluno preenche os próprios dados, endereço e plano,
 * e já paga pelo Apex Pay (cartão automático ou Pix) ou combina o pagamento direto com o personal.
 */
class StudentSignupController extends Controller
{
    // ── Lado do personal ──────────────────────────────────────────────────────

    /** Link do personal logado (cria na primeira vez). */
    public static function linkFor(User $personal): string
    {
        if (! $personal->signup_token) {
            $personal->forceFill(['signup_token' => self::newToken()])->save();
        }

        return route('student-signup.show', $personal->signup_token);
    }

    /** Gerar novo link: o antigo para de funcionar. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['signup_token' => self::newToken()])->save();

        return back()->with('success', 'Link novo gerado. O link antigo não funciona mais.')->with('signup_link_open', true);
    }

    /** Aparência da página do link: cor e logo (a logo é a mesma do Perfil, dos PDFs e da imagem para postar). */
    public function saveLook(Request $request)
    {
        $v = $request->validate([
            'signup_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'signup_color.regex' => 'Cor inválida.',
            'logo.image' => 'A logo precisa ser uma imagem (PNG, JPG ou WEBP).',
            'logo.max' => 'A logo pode ter no máximo 4 MB.',
        ]);
        $user = $request->user();
        $data = ['signup_color' => strtolower($v['signup_color'])];
        if ($request->hasFile('logo')) {
            if (! empty($user->brand_logo_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->brand_logo_path);
            }
            $data['brand_logo_path'] = $request->file('logo')->store('brand-logos', 'public');
        }
        $user->forceFill($data)->save();

        return back()->with('success', 'Aparência da página de cadastro salva.')->with('signup_link_open', true);
    }

    private static function newToken(): string
    {
        do {
            $token = Str::lower(Str::random(10));
        } while (User::where('signup_token', $token)->exists());

        return $token;
    }

    // ── Lado do aluno (sem login) ─────────────────────────────────────────────

    public function show(string $token, PaymentGateway $gateway)
    {
        $personal = $this->personal($token);
        if ($blocked = $this->unavailable($personal)) {
            return $blocked;
        }

        $plans = $this->plans($personal);
        $apexPay = $this->apexPay($personal, $gateway);
        $min = (float) config('apexpay.min_charge');

        return view('signup.student', [
            'personal' => $personal,
            'plans' => $plans,
            'apexPay' => $apexPay,
            // O que cada plano aceita pelo app: cartão automático e/ou Pix
            'payable' => $plans->mapWithKeys(fn (FinancialPlan $p) => [$p->id => [
                'card' => $apexPay && $this->cardFits($p),
                'pix' => $apexPay && (float) $p->price >= $min,
            ]]),
            'token' => $token,
        ]);
    }

    public function store(Request $request, string $token, PaymentGateway $gateway)
    {
        $personal = $this->personal($token);
        if ($blocked = $this->unavailable($personal)) {
            return $blocked;
        }
        $plans = $this->plans($personal);
        $apexPay = $this->apexPay($personal, $gateway);

        $request->merge([
            'cpf' => preg_replace('/\D/', '', (string) $request->cpf),
            'phone' => preg_replace('/\D/', '', (string) $request->phone),
            'email' => Str::lower(trim((string) $request->email)),
        ]);

        $methods = ['manual'];
        if ($apexPay) {
            $methods[] = 'pix';
            $methods[] = 'card';
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|min:10|max:13',
            'cpf' => ['required', 'string', 'unique:users,cpf', new Cpf],
            'birth_date' => 'required|date|before:today',
            'gender' => 'required|in:M,F,O',
            'password' => 'required|string|min:6|confirmed',
            // Endereço é opcional, menos para pagar no cartão (a página de pagamento pede)
            'address_cep' => ['nullable', 'required_if:pay_method,card', 'regex:/^\d{5}-\d{3}$/'],
            'address_state' => 'nullable|required_if:pay_method,card|string|size:2',
            'address_city' => 'nullable|required_if:pay_method,card|string|max:255',
            'address_street' => 'nullable|required_if:pay_method,card|string|max:255',
            'address_neighborhood' => 'nullable|required_if:pay_method,card|string|max:255',
            'address_number' => 'nullable|required_if:pay_method,card|string|max:30',
            'plan_id' => [$plans->isNotEmpty() ? 'required' : 'nullable', 'integer', Rule::in($plans->pluck('id')->all())],
            'pay_method' => [$plans->isNotEmpty() ? 'required' : 'nullable', Rule::in($methods)],
        ], [
            'email.unique' => 'Este e-mail já tem cadastro no Apex. Entre com ele ou fale com seu personal.',
            'cpf.unique' => 'Este CPF já tem cadastro no Apex. Fale com seu personal.',
            'phone.required' => 'Informe seu WhatsApp.',
            'phone.min' => 'WhatsApp incompleto. Coloque o DDD.',
            'password.confirmed' => 'As duas senhas não são iguais.',
            'password.min' => 'A senha precisa ter pelo menos 6 caracteres.',
            'birth_date.before' => 'Data de nascimento inválida.',
            'plan_id.required' => 'Escolha um plano.',
            'plan_id.in' => 'Escolha um dos planos da lista.',
            'pay_method.required' => 'Escolha como vai pagar.',
            'pay_method.in' => 'Escolha uma das formas de pagamento.',
            'address_cep.required_if' => 'Para pagar no cartão, preencha o endereço (CEP).',
            'address_state.required_if' => 'Para pagar no cartão, preencha o endereço (UF).',
            'address_city.required_if' => 'Para pagar no cartão, preencha o endereço (cidade).',
            'address_street.required_if' => 'Para pagar no cartão, preencha o endereço (rua).',
            'address_neighborhood.required_if' => 'Para pagar no cartão, preencha o endereço (bairro).',
            'address_number.required_if' => 'Para pagar no cartão, preencha o endereço (número).',
        ]);

        $plan = ! empty($data['plan_id']) ? $plans->firstWhere('id', (int) $data['plan_id']) : null;
        $method = $plan ? $data['pay_method'] : null;
        // Cartão automático só para planos mensais/trimestrais/... com valor acima do mínimo
        if ($method === 'card' && ! $this->cardFits($plan)) {
            return back()->withInput()->withErrors(['pay_method' => 'Este plano não aceita cobrança automática no cartão. Escolha Pix ou pagar direto ao personal.']);
        }
        if ($method === 'pix' && (float) $plan->price < (float) config('apexpay.min_charge')) {
            return back()->withInput()->withErrors(['pay_method' => 'O valor deste plano é menor que o mínimo para pagar pelo app. Escolha pagar direto ao personal.']);
        }

        $data['address_state'] = $data['address_state'] ? mb_strtoupper($data['address_state']) : null;
        $data['address'] = \App\Support\StudentAddress::line($data); // endereço é opcional

        [$student, $sp] = DB::transaction(function () use ($data, $personal, $plan) {
            $student = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'phone' => $data['phone'],
                'cpf' => $data['cpf'],
                'address' => $data['address'],
                'address_cep' => $data['address_cep'],
                'address_state' => $data['address_state'],
                'address_city' => $data['address_city'],
                'address_street' => $data['address_street'],
                'address_neighborhood' => $data['address_neighborhood'],
                'address_number' => $data['address_number'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'assessment_frequency' => 90, // padrão do link; o personal muda em Editar
                'password' => Hash::make($data['password']),
                'role' => 'aluno',
            ]);

            ProfessionalStudent::create([
                'student_id' => $student->id,
                'professional_id' => $personal->id,
                'type' => 'personal',
                'signup_alert_at' => now(), // aviso no sininho do personal
            ]);

            $sp = null;
            if ($plan) {
                StudentPlanChange::create([
                    'personal_id' => $personal->id, 'student_id' => $student->id, 'action' => 'vinculou',
                    'from_plan' => null, 'from_price' => null, 'to_plan' => $plan->name, 'to_price' => (float) $plan->price,
                    'reason' => 'Cadastro pelo link do personal',
                ]);
                $sp = StudentBilling::assign($personal->id, $student->id, $plan, [
                    'start_date' => now()->toDateString(),
                    'paid_now' => false,
                ]);
            }

            return [$student, $sp];
        });

        Log::info('Aluno cadastrado pelo link do personal', ['personal' => $personal->id, 'student' => $student->id, 'method' => $method]);

        Auth::login($student);
        $request->session()->regenerate();
        SignupWhatsapp::remember($method);

        if ($sp && in_array($method, ['card', 'pix'], true)) {
            try {
                $charge = $method === 'card'
                    ? $gateway->subscribe($sp)
                    : $gateway->payWithPix(Payment::where('student_plan_id', $sp->id)->where('status', 'pending')->orderBy('due_date')->firstOrFail());

                return redirect()->away($charge->checkout_url);
            } catch (GatewayException $e) {
                Log::warning('Cadastro pelo link: não abriu o pagamento', ['student' => $student->id, 'error' => $e->getMessage()]);

                return redirect()->route('student-signup.done')->with('signup_pay_error', $e->getMessage());
            }
        }

        return redirect()->route('student-signup.done');
    }

    /** Tela final para quem escolheu pagar direto ao personal (ou quando o pagamento não abriu). */
    public function done(Request $request)
    {
        $student = $request->user();
        abort_unless($student && $student->role === 'aluno', 404);
        $sp = StudentPlan::with('financialPlan', 'personal')->where('student_id', $student->id)->latest('id')->first();
        $personal = $sp?->personal ?? ProfessionalStudent::where('student_id', $student->id)->latest('id')->first()?->professional;

        // Cartão e Pix só caem nesta tela quando o pagamento não abriu (vale também ao recarregar a página)
        $payFailed = session('signup_pay_error') || in_array(SignupWhatsapp::method(), ['card', 'pix'], true);

        return view('signup.student-done', [
            'student' => $student,
            'personal' => $personal,
            'sp' => $sp,
            'payError' => session('signup_pay_error'),
            'whatsapp' => SignupWhatsapp::link($student, $personal, $sp, $payFailed),
        ]);
    }

    // ── Ajudantes ─────────────────────────────────────────────────────────────

    private function personal(string $token): User
    {
        abort_unless(preg_match('/^[a-z0-9]{6,32}$/', $token), 404);

        return User::where('signup_token', $token)->whereIn('role', ['personal', 'nutricionista'])->firstOrFail();
    }

    /** Personal desativado ou sem vaga: mostra aviso em vez do formulário. */
    private function unavailable(User $personal)
    {
        $reason = null;
        if ($personal->is_active === false) {
            $reason = 'O cadastro por este link está pausado.';
        } else {
            $max = $personal->max_students ?? 0;
            if (! \App\Support\ApexPlans::isUnlimited($max) && $personal->students()->count() >= $max) {
                $reason = 'O cadastro por este link está pausado no momento.';
            }
        }

        return $reason ? response()->view('signup.student-unavailable', compact('personal', 'reason'), 200) : null;
    }

    private function plans(User $personal)
    {
        return FinancialPlan::where('personal_id', $personal->id)->where('active', true)->orderBy('price')->get();
    }

    /** O personal recebe pelo Apex Pay? */
    private function apexPay(User $personal, PaymentGateway $gateway): bool
    {
        return CardSubscriptions::visibleTo($personal) && $gateway->accepts($personal->id);
    }

    private function cardFits(FinancialPlan $plan): bool
    {
        $sp = new StudentPlan(['periodicity' => $plan->periodicity, 'financial_plan_id' => $plan->id, 'charges_left' => $plan->duration_cycles]);
        $sp->setRelation('financialPlan', $plan);

        return AsaasGateway::supports($sp);
    }
}
