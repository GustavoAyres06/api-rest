<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class TermooController extends Controller
{
    private $arquivoJogos = 'jogos.json';

    // Função auxiliar para carregar as palavras do dicionário oficial
   private function carregarDicionario()
    {
        // Alinha o caminho para ler o arquivo palavras.txt que está na sua pasta storage/app/
        $caminhoArquivo = storage_path('app/palavras.txt');

       /* if (!file_exists($caminhoArquivo)) {
            // Fallback caso o arquivo suma
            return ["carro", "casas", "pedra", "verde", "praia", "folha", "termo"];
        }*/

        $conteudo = file_get_contents($caminhoArquivo);

        // 1. Remove os comentários que começam com //
        $conteudo = preg_replace('/\/\/.*$/m', '', $conteudo);

        // 2. Procura por tudo o que estiver dentro de aspas simples ou duplas (pega só as palavras)
        preg_match_all('/[\'"]([a-zA-ZáéíóúâêôãõçÁÉÍÓÚÂÊÔÃÕÇ]{5})[\'"]/', $conteudo, $matches);

        // Se a regex encontrar as palavras filtradas puras, retorna elas
        if (!empty($matches[1])) {
            return array_map('mb_strtolower', $matches[1]);
        }

        // Fallback de contingência caso a regex falhe na estrutura
       // return ["carro", "casas", "pedra", "verde", "praia", "folha", "termo"];
    }

    private function carregarJogos()
    {
        if (!Storage::exists($this->arquivoJogos)) {
            Storage::put($this->arquivoJogos, json_encode([]));
        }

        return json_decode(Storage::get($this->arquivoJogos), true);
    }

    private function salvarJogos($jogos)
    {
        Storage::put($this->arquivoJogos, json_encode($jogos, JSON_PRETTY_PRINT));
    }

    // 1. POST /api/iniciar-jogo
    public function iniciarJogo()
    {
        $idJogo = Str::uuid()->toString();
        
        // Carrega do dicionário oficial e sorteia uma palavra
        $palavras = $this->carregarDicionario();
        $palavraSecreta = strtolower($palavras[array_rand($palavras)]);

        $jogos = $this->carregarJogos();

        $jogos[$idJogo] = [
            'palavra' => $palavraSecreta,
            'tentativas' => 0,
            'status' => 'em_andamento'
        ];

        $this->salvarJogos($jogos);

        return response()->json([
            'idJogo' => $idJogo,
            'tamanhoPalavra' => 5,
            'tentativasMaximas' => 6
        ])->header('Content-Type', 'application/json');
    }

    // 2. POST /api/validar-tentativa
    public function validarTentativa(Request $request, $id)
    {
        //idJogo vira id
        $idJogo = $id;

        //Carrega liste salva no JSON
        $jogos = $this->carregarJogos();

        //Valida se existe a partida
        if (!$idJogo || !isset($jogos[$idJogo])) {
            return response()->json([
                'erro' => 'Jogo não encontrado',
                'palavraValida' => false
            ], 404)->header('Contnet-Type', 'application/json');
        }
        //captura palpite
        $palavraChutada = trim($request->input('palpite') ?? $request->input('palavra'));

       // Captura o palpite limpo
        $palavraChutada = mb_strtolower(trim($request->input('palpite') ?? $request->input('palavra')), 'UTF-8');

        // 1. Validação de tamanho (5 letras)
        if (mb_strlen($palavraChutada, 'UTF-8') !== 5) {
            return response()->json([
                'erro' => 'A palavra deve ter exatamente 5 letras.',
                'palavraValida' => false
            ], 400)->header('Content-Type', 'application/json');
        }

        // 2. VALIDAÇÃO DO DICIONÁRIO (Resolve o problema de "palavra válida")
        $dicionario = $this->carregarDicionario();
        
        // Deixa todas as palavras do dicionário em minúsculas para comparar sem erro
        $dicionarioMinusculo = array_map(function($p) {
            return mb_strtolower(trim($p), 'UTF-8');
        }, $dicionario);

        // Se a palavra chutada NÃO existir no seu palavras.txt, avisa o site do professor
        if (!in_array($palavraChutada, $dicionarioMinusculo)) {
            return response()->json([
                'erro' => 'Palavra não encontrada no dicionário.',
                'palavraValida' => false // Avisa o site que a palavra é inválida
            ], 400)
            ->header('Content-Type', 'application/json')
            ->header('Access-Control-Allow-Origin', '*');
        }

        $jogoAtual = $jogos[$idJogo];

        if (isset($jogoAtual['status']) && $jogoAtual['status'] !== 'em_andamento') {
            return response()->json([
                'erro' => "A palavra deve ter exatamente 5 letras.",
                'palavraValida' => false
            ], 400)->header('content-Type', 'application/json');
        }
        $palavraCorreta = $jogoAtual['palavra'];
        $resultado = [];

        for ($i = 0; $i < 5; $i++) {
            $letra = $palavraChutada[$i];

            if ($letra === $palavraCorreta[$i]) {
                $status = 'correta';
            } elseif (strpos($palavraCorreta, $letra) !== false) {
                $status = 'presente';
            } else {
                $status = 'ausente';
            }
            $resultado[] = [
                'letra' => $letra,
                'status' => $status
            ];
        }

        $jogos[$idJogo]['tentativas']++;
        $tentativasUsadas = $jogos[$idJogo]['tentativas'];
        $tentativasRestantes = 6 - $tentativasUsadas;

        $venceu = ($palavraChutada === $palavraCorreta);

        if ($venceu) {
            $jogos[$idJogo]['status'] = 'vitoria';
        } elseif ($tentativasRestantes <= 0) {
            $jogos[$idJogo]['status'] = 'derrota';
        }

        $this->salvarJogos($jogos);

        return response()->json([
            'resultado' => $resultado,
            'venceu' => $venceu,
            'tentativasRestantes' => $tentativasRestantes,
            'palavraValida' => true
        ], 200)
        ->header('Content-Type', 'application/json')
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
    }
}