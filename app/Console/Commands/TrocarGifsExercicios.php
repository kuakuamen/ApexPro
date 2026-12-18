<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Models\LibraryTemplate;
use App\Services\ExerciseCatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Troca os GIFs antigos (gifdotreino) pelos GIFs reais da pasta "GIF Real".
 *
 * 1. Copia cada GIF listado em database/data/exercicios_gifs.json para public/media/exercicios/.
 * 2. Gera o catálogo novo em storage/app/exercicios_catalog.json (nome, grupo e endereço de cada GIF).
 * 3. Atualiza os treinos e modelos salvos que apontavam para um GIF antigo:
 *    - com correspondência (database/data/gifdotreino_para_reais.json): passa a usar o GIF novo e o nome novo;
 *    - sem equivalente: o exercício fica como está, com o GIF antigo (use --manter-antigos para não apagar os arquivos).
 * 4. Apaga os GIFs antigos (public/media/gifdotreino) e o catálogo antigo.
 *
 * Uso: php artisan apex:trocar-gifs "C:\Users\...\GIF Real"
 */
class TrocarGifsExercicios extends Command
{
    protected $signature = 'apex:trocar-gifs
        {origem? : Pasta "GIF Real" com os GIFs novos (pode omitir se os GIFs já foram copiados)}
        {--origem-3d= : Pasta "GIF 3D" com os GIFs 3D (pode omitir se já foram copiados)}
        {--manter-antigos : Não apaga a pasta public/media/gifdotreino nem o catálogo antigo}
        {--simular : Só mostra o que seria feito, sem mudar nada}';

    protected $description = 'Troca os GIFs antigos dos exercícios pelos GIFs reais e atualiza todas as referências';

    private const LISTA = 'database/data/exercicios_gifs.json';
    private const LISTA_3D = 'database/data/exercicios_gifs_3d.json';
    private const LISTA_VIDEOS = 'database/data/exercicios_videos_3d.json';
    private const MAPA = 'database/data/gifdotreino_para_reais.json';
    private const MAPA_3D = 'database/data/gifdotreino_para_3d.json';
    private const PASTA_NOVA = 'media/exercicios';
    private const PASTA_ANTIGA = 'media/gifdotreino';

    private bool $simular = false;

    public function handle(): int
    {
        $this->simular = (bool) $this->option('simular');

        $lista = $this->lerJson(base_path(self::LISTA));
        $mapa = $this->lerJson(base_path(self::MAPA));
        if (! $lista) {
            $this->error('Lista de GIFs não encontrada: ' . self::LISTA);

            return self::FAILURE;
        }

        $lista3d = $this->lerJson(base_path(self::LISTA_3D));
        if (! $this->copiarGifs($lista, $this->argument('origem'), 'GIF Real')
            || ($lista3d && ! $this->copiarGifs($lista3d, $this->option('origem-3d'), 'GIF 3D'))) {
            return self::FAILURE;
        }
        // Os GIFs 3D são um adicional: entram depois, sem mudar nome nem endereço dos atuais.
        $lista = array_merge($lista, $lista3d);

        // Vídeos 3D (mp4 sem som + capa jpg, já convertidos em public/media/exercicios/videos):
        // só entram no catálogo; não trocam a mídia de treinos já salvos.
        $videos = $this->lerJson(base_path(self::LISTA_VIDEOS));
        if ($videos && ! $this->copiarGifs($videos, null, 'vídeos 3D')) {
            return self::FAILURE;
        }
        $this->gerarCatalogo(array_merge($lista, $videos));
        $this->atualizarBanco($lista, $mapa);

        if (! $this->option('manter-antigos')) {
            $this->apagarAntigos();
        }

        $this->newLine();
        $this->info($this->simular ? 'Simulação concluída (nada foi alterado).' : 'Pronto: GIFs trocados.');

        return self::SUCCESS;
    }

    private function copiarGifs(array $lista, ?string $origem, string $rotulo): bool
    {
        $destino = public_path(self::PASTA_NOVA);

        if (! $origem) {
            $faltando = collect($lista)->reject(fn ($g) => is_file($destino . '/' . $g['arquivo']))->count();
            if ($faltando > 0) {
                $this->error("Faltam {$faltando} GIFs em public/" . self::PASTA_NOVA . ". Informe a pasta \"{$rotulo}\".");

                return false;
            }
            $this->info("GIFs ({$rotulo}) já estão em public/" . self::PASTA_NOVA . '.');

            return true;
        }

        $origem = rtrim($origem, '\\/');
        if (! is_dir($origem)) {
            $this->error("Pasta não encontrada: {$origem}");

            return false;
        }

        if (! $this->simular) {
            File::ensureDirectoryExists($destino);
        }

        $copiados = 0;
        $iguais = 0;
        $naoAchados = [];
        $bar = $this->output->createProgressBar(count($lista));
        foreach ($lista as $g) {
            $de = $origem . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $g['origem']);
            $para = $destino . DIRECTORY_SEPARATOR . $g['arquivo'];
            if (! is_file($de)) {
                $naoAchados[] = $g['origem'];
            } elseif (is_file($para) && filesize($para) === filesize($de)) {
                $iguais++;
            } else {
                if (! $this->simular) {
                    copy($de, $para);
                }
                $copiados++;
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info("GIFs copiados ({$rotulo}): {$copiados} (já estavam lá: {$iguais}).");

        if ($naoAchados) {
            $this->warn(count($naoAchados) . ' GIFs da lista não estão na pasta de origem:');
            foreach ($naoAchados as $n) {
                $this->line('  - ' . $n);
            }
        }

        return true;
    }

    private function gerarCatalogo(array $lista): void
    {
        $catalogo = [];
        foreach ($lista as $g) {
            $chave = pathinfo($g['arquivo'], PATHINFO_FILENAME);
            $catalogo[$chave] = [
                'name' => $g['nome'],
                'name_canonical' => $chave,
                'group' => $g['grupo'],
                'source_path' => $g['origem'],
                'local_path' => '/' . self::PASTA_NOVA . '/' . $g['arquivo'],
                'source' => 'gif-real',
            ];
        }

        if (! $this->simular) {
            File::put(
                storage_path('app/' . ExerciseCatalogService::CATALOG_FILE),
                json_encode($catalogo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
        }
        $this->info('Catálogo novo: ' . count($catalogo) . ' exercícios (storage/app/' . ExerciseCatalogService::CATALOG_FILE . ').');
    }

    /** Treinos dos alunos e modelos salvos na Biblioteca que usavam GIF antigo. */
    private function atualizarBanco(array $lista, array $mapa): void
    {
        $base = rtrim((string) config('app.url'), '/');

        // chave antiga (nome do arquivo ou nome do exercício normalizado) => [nome novo, url nova]
        $porChave = [];
        foreach ($mapa as $chaveAntiga => $m) {
            $novo = ['name' => $m['novo'], 'url' => $base . '/' . self::PASTA_NOVA . '/' . $m['arquivo']];
            $porChave[Str::slug($chaveAntiga)] = $novo;
            $porChave[Str::slug($m['antigo'])] = $novo;
        }

        // Mesmo nome no catálogo novo (ignorando maiúsculas e acentos), ex.: "Supino Reto com Barra" => supino-reto-com-barra.gif
        $porNomeNovo = [];
        foreach ($lista as $g) {
            $novo = ['name' => $g['nome'], 'url' => $base . '/' . self::PASTA_NOVA . '/' . $g['arquivo']];
            $porNomeNovo[Str::slug(pathinfo($g['arquivo'], PATHINFO_FILENAME))] ??= $novo;
            $porNomeNovo[Str::slug($g['nome'])] ??= $novo;
        }
        // GIF 3D com sufixo "(3D)"/"(variação)" no nome: também casa pelo nome sem o sufixo, se nenhum atual casou.
        foreach ($lista as $g) {
            $semSufixo = preg_replace('/\s*\((3D|variação)[^)]*\)$/u', '', $g['nome']);
            $porNomeNovo[Str::slug($semSufixo)] ??= ['name' => $g['nome'], 'url' => $base . '/' . self::PASTA_NOVA . '/' . $g['arquivo']];
        }
        // Equivalências conferidas à mão (nome antigo => arquivo novo), para nomes que não batem letra por letra.
        foreach ($this->lerJson(base_path(self::MAPA_3D)) as $antigo => $arquivo) {
            $g = collect($lista)->firstWhere('arquivo', $arquivo);
            if ($g) {
                $porChave[Str::slug($antigo)] ??= ['name' => $g['nome'], 'url' => $base . '/' . self::PASTA_NOVA . '/' . $g['arquivo']];
            }
        }

        $resolver = function (string $url, string $nome) use ($porChave, $porNomeNovo): ?array {
            $arquivo = Str::slug(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME));
            $slugNome = Str::slug($nome);

            return $porChave[$arquivo] ?? $porChave[$slugNome] ?? $porNomeNovo[$slugNome] ?? null;
        };

        $trocados = 0;
        $semGif = 0;
        $semGifNomes = [];

        $run = function () use ($resolver, &$trocados, &$semGif, &$semGifNomes) {
            Exercise::query()
                ->where(fn ($q) => $q->where('video_url', 'like', '%/media/gifdotreino/%')->orWhere('video_url', 'like', '%gifdotreino.com%'))
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($resolver, &$trocados, &$semGif, &$semGifNomes) {
                    foreach ($rows as $ex) {
                        $novo = $resolver((string) $ex->video_url, (string) $ex->name);
                        if ($novo) {
                            $trocados++;
                            $this->simular || $ex->forceFill(['name' => $novo['name'], 'video_url' => $novo['url']])->save();
                        } else {
                            $semGif++;
                            $semGifNomes[$ex->name] = true;
                        }
                    }
                });

            LibraryTemplate::query()->where('type', '!=', 'dieta')->orderBy('id')->each(function (LibraryTemplate $tpl) use ($resolver, &$trocados, &$semGif, &$semGifNomes) {
                $data = $tpl->data ?? [];
                $mudou = false;
                foreach ($data['days'] ?? [] as $d => $day) {
                    foreach ($day['exercises'] ?? [] as $e => $ex) {
                        $url = (string) ($ex['video_url'] ?? '');
                        if ($url === '' || ! str_contains($url, 'gifdotreino')) {
                            continue;
                        }
                        $novo = $resolver($url, (string) ($ex['name'] ?? ''));
                        if ($novo) {
                            $trocados++;
                            $data['days'][$d]['exercises'][$e]['name'] = $novo['name'];
                            $data['days'][$d]['exercises'][$e]['video_url'] = $novo['url'];
                        } else {
                            $semGif++;
                            $semGifNomes[(string) ($ex['name'] ?? '')] = true;
                            continue; // sem equivalente: mantém o GIF antigo
                        }
                        $mudou = true;
                    }
                }
                if ($mudou && ! $this->simular) {
                    $tpl->forceFill(['data' => $data])->save();
                }
            });
        };

        $this->simular ? $run() : DB::transaction($run);

        $this->info("Exercícios salvos com GIF novo: {$trocados}. Sem equivalente (mantêm o GIF antigo): {$semGif}.");
        if ($semGifNomes) {
            $this->line('  Mantêm o GIF antigo: ' . implode('; ', array_slice(array_keys($semGifNomes), 0, 60)) . (count($semGifNomes) > 60 ? '; ...' : ''));
        }
    }

    private function apagarAntigos(): void
    {
        $pasta = public_path(self::PASTA_ANTIGA);
        $catalogo = storage_path('app/gifdotreino_catalog.json');

        if (is_dir($pasta)) {
            $n = count(File::files($pasta));
            $this->simular || File::deleteDirectory($pasta);
            $this->info("GIFs antigos apagados: {$n} (public/" . self::PASTA_ANTIGA . ').');
        } else {
            $this->line('Pasta public/' . self::PASTA_ANTIGA . ' não existe aqui (nada a apagar).');
        }
        if (is_file($catalogo)) {
            $this->simular || File::delete($catalogo);
            $this->info('Catálogo antigo apagado (storage/app/gifdotreino_catalog.json).');
        }

        // Miniaturas do PDF geradas a partir dos GIFs antigos
        $thumbs = storage_path('app/pdf-thumbs');
        if (is_dir($thumbs) && ! $this->simular) {
            File::cleanDirectory($thumbs);
        }
    }

    private function lerJson(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }
}
