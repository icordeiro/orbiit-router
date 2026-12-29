# Roteamento estrito · guia de migração

O modo estrito é opcional e recomendado para o Meu Patrimônio. Use uma instância do roteador por aplicação. A configuração padrão preserva o comportamento de despacho da versão 1.1.0. Antes de migrar outra aplicação, confira o contrato de cada rota e execute os testes desse projeto.

## Configuração

```php
use Orbiit\Router\Pipeline;
use Orbiit\Router\Router;

$router = new Router(
    baseUrl: 'http://localhost:8002',
    pipeline: new Pipeline(resolver: fn(string $key) => $container->get($key)),
    strictRouting: true,
);
$router->setResolver(fn(string $class) => $container->get($class));
$router->loadController(HealthController::class);
```

O exemplo pressupõe um contêiner com método get e a classe HealthController já importada. Para classes sem dependências, basta criar `new Router(strictRouting: true)` e carregar o controller. O resolver dos middlewares precisa devolver uma instância de MiddlewareInterface. Uma instância fornecida diretamente continua válida. A resolução é preguiçosa e um bloqueio interrompe a cadeia. Falha de configuração não representa recusa de acesso do usuário.

## Parâmetros e compatibilidade

- Use `string $etiqueta` para identificadores como 000184. Valores mistos ou não tipados chegam como texto no modo estrito. O modo legado continua usando a conversão numérica automática.
- Use `int $id` para inteiros decimais no intervalo do PHP. Zeros à esquerda, expoentes e decimais não correspondem a esse tipo. Um float deve ser finito. Restrições de negócio, como exigir um ID positivo, ficam com a aplicação.
- O nome do placeholder deve coincidir com o argumento do método. São aceitos de 1 a 32 caracteres ASCII alfanuméricos ou sublinhado, sem dígito inicial. Um placeholder aparece uma vez por rota. Métodos devem ser públicos. Uniões, objetos, argumentos variádicos e referências não são suportados como parâmetros de caminho no modo estrito.
- Rotas são consideradas na ordem de registro. Prefira rotas literais antes das parametrizadas. A rota / dentro do grupo /api passa a aceitar /api e /api/. Use nomes únicos.
- A geração de URL codifica cada segmento uma vez. Forneça valores originais e respeite o tipo do parâmetro. A validação de tipos acontece no despacho. Não decodifique novamente os parâmetros no controller.
- Passe REQUEST_URI original para dispatch. Caminhos malformados e separadores codificados são rejeitados. A geração e a interpretação de URLs devem ser testadas também no seu proxy.
- O método público execute é de baixo nível. No modo estrito, ele espera argumentos já tipados. Para rotas HTTP use dispatch.

## Integração HTTP

O roteador resolve a rota e lança exceções. O adaptador HTTP é responsável pelo status, cabeçalhos e representação do corpo. O [exemplo JSON](../example/index.php) implementa esse mapeamento. No modo estrito o resolver de controller recebe o nome canônico da classe sem barra inicial.

| Caso | Resposta do adaptador |
| --- | --- |
| Caminho inexistente ou identificador que não corresponde a nenhuma rota | 404 |
| Caminho compatível com outro verbo | 405 e Allow com os verbos de getAllowedMethods() |
| Erro inesperado, incluindo middleware inválido | 500 com mensagem pública genérica |

Registre HEAD e OPTIONS explicitamente quando necessários. Referência para o cabeçalho Allow em [RFC 9110 § 15.5.6](https://www.rfc-editor.org/rfc/rfc9110#section-15.5.6).

## Validação

```bash
composer install --no-interaction --prefer-dist
composer check
composer audit
php example/index.php /user/000184 GET
php benchmarks/router.php legacy
php benchmarks/router.php strict
```

O microbenchmark mede apenas o processo PHP local. Para comparar com o código da versão publicada, passe como último argumento o diretório src de um checkout local confiável da v1.1.0 ao executar o modo legacy. A referência usa o mesmo controller de testes. Para decidir sobre cache de rotas, meça também a aplicação com o volume real de rotas e a configuração de produção.

## Adoção gradual

Teste a rota de saúde antes de adicionar autenticação. Ao migrar, verifique o código de estado e os cabeçalhos nos clientes. Retirar a opção strictRouting restaura o despacho anterior, inclusive suas limitações. Mantenha a versão anterior fixada no composer.lock dos consumidores até validar seus testes de integração.
