<?php

namespace App\Http\Controllers;

use App\Support\Boneco;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** "Meu boneco" do app do aluno: boneco 3D que evolui com os treinos e que o aluno personaliza. */
class BonecoController extends Controller
{
    /** GET /aluno/boneco */
    public function show(Request $request)
    {
        $me = Auth::user();
        if (! Boneco::enabled($me)) {
            return redirect()->route('student.dashboard');
        }

        // Sem sexo no cadastro (ou "Outro"): o aluno escolhe o boneco uma vez.
        $pick = $request->query('boneco');
        if (Boneco::genderOf($me) === null && in_array($pick, ['f', 'm'], true)) {
            $me->forceFill(['boneco_look' => ['gender' => $pick, 'on' => true]])->save(); // trocou de boneco: começa do visual padrão

            return redirect()->route('student.boneco');
        }

        $stats = Boneco::stats($me);
        $gender = Boneco::bonecoGender($me);

        return view('student.boneco', [
            'b' => $stats,
            'gender' => $gender,
            'body' => $gender ? Boneco::body($me, $gender) : ['now' => null, 'first' => null, 'count' => 0],
            'look' => Boneco::look($me) + ($gender ? ['character' => Boneco::character($me, $gender)] : []),
            'canSwitch' => Boneco::genderOf($me) === null,
        ]);
    }

    /** POST /aluno/boneco/ativar — o aluno liga (on=1) ou desliga (on=0) o boneco. Nada do visual se perde. */
    public function toggle(Request $request)
    {
        $me = Auth::user();
        $on = $request->boolean('on');
        $me->forceFill(['boneco_look' => array_merge($me->boneco_look ?? [], ['on' => $on])])->save();

        return $on
            ? redirect()->route('student.boneco')
            : redirect()->route('student.dashboard')->with('success', 'Boneco desativado. Você pode ativar de novo quando quiser.');
    }

    /** POST /aluno/boneco/visual — salva pele, olhos, cabelo e roupa. */
    public function saveLook(Request $request)
    {
        $me = Auth::user();
        $hex = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $v = $request->validate([
            'skin' => $hex, 'eyes' => $hex, 'hair' => $hex, 'top' => $hex, 'bottom' => $hex, 'shoe' => $hex,
            'hairStyle' => 'nullable|in:' . implode(',', Boneco::HAIR_STYLES),
            'beard' => 'nullable|boolean',
            // personagem pronto (estilo img): só os do sexo do boneco
            'character' => 'nullable|in:' . implode(',', array_column(Boneco::characters(Boneco::bonecoGender($me) ?? 'm'), 0)),
        ]);
        $look = array_merge($me->boneco_look ?? [], array_filter($v, fn ($x) => $x !== null));
        if (array_key_exists('beard', $v)) {
            $look['beard'] = (bool) $v['beard'];
        }
        $me->forceFill(['boneco_look' => $look])->save();

        return response()->json(['ok' => true, 'look' => Boneco::look($me)]);
    }
}
