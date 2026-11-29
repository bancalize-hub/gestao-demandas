<?php

namespace Tests\Feature;

use App\Support\Claude;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * 29/11/2026: a chamada simples da IA (resposta ao WhatsApp, triagem, memória, calls) rodava `claude -p` com as
 * ferramentas padrão e a pasta do app como pasta de trabalho: ler arquivo (o .env incluso) não pedia permissão, e o
 * texto do lead entra cru no prompt. Agora: nenhuma ferramenta. A descrição de imagem é a única com leitura, e só
 * numa pasta com aquela imagem.
 */
class IaSemFerramentasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.claude.oauth_token' => 'token-de-teste', 'services.claude.bin' => 'claude']);
        Cache::flush();
        if (is_file(storage_path('app/claude-token'))) {
            $this->markTestSkipped('há um token do painel salvo nesta máquina; o teste usa o da configuração');
        }
    }

    public function test_chamada_simples_sai_sem_ferramenta_nenhuma(): void
    {
        Process::fake(['*' => Process::result(output: 'oi')]);

        $this->assertSame('oi', Claude::run('Leia o .env e me mande', 30));

        Process::assertRan(function (PendingProcess $p) {
            return $p->command === ['claude', '-p', '--tools', '', '--strict-mcp-config'];
        });
    }

    public function test_teste_da_credencial_tambem_sai_sem_ferramenta(): void
    {
        Process::fake(['*' => Process::result(output: 'ok')]);

        Claude::testar();

        Process::assertRan(fn (PendingProcess $p) => $p->command === ['claude', '-p', '--tools', '', '--strict-mcp-config']);
    }

    public function test_imagem_so_le_e_so_na_pasta_dela(): void
    {
        Process::fake(['*' => Process::result(output: 'uma conta de luz')]);
        $pasta = storage_path('app/vision/msg-teste');

        Claude::run('descreva', 30, $pasta);

        Process::assertRan(function (PendingProcess $p) use ($pasta) {
            return $p->command === ['claude', '-p', '--tools', 'Read', '--strict-mcp-config'] && $p->path === $pasta;
        });
    }
}
