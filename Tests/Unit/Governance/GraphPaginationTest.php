<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Governance;

use Lex\Entra\Identity\Error\IncompleteGraphResultException;
use Lex\Entra\Identity\Service\MicrosoftEntra\AbstractMicrosoftEntraService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use TheNetworg\OAuth2\Client\Provider\Azure;
use TheNetworg\OAuth2\Client\Token\AccessToken;

#[AllowMockObjectsWithoutExpectations]
final class GraphPaginationTest extends TestCase
{
    public function testARepeatedNextLinkIsNotTreatedAsAnEmptyAssignmentSet(): void
    {
        $this->expectException(IncompleteGraphResultException::class);
        $this->expectExceptionMessage('incomplete');
        $this->pages([
            ['value' => [['id' => 'one']], '@odata.nextLink' => 'https://graph.test/page-2'],
            ['value' => [['id' => 'two']], '@odata.nextLink' => 'https://graph.test/page-2'],
        ]);
    }

    public function testAPageWithoutValuesIsNotEvidenceOfRemoval(): void
    {
        $this->expectException(IncompleteGraphResultException::class);
        $this->expectExceptionMessage('not evidence');
        $this->pages([
            ['@odata.context' => 'https://graph.microsoft.com'],
        ]);
    }

    public function testAnErrorPageDoesNotBecomeAnEmptyResult(): void
    {
        $this->expectException(IncompleteGraphResultException::class);
        $this->pages([
            ['error' => ['code' => 'TooManyRequests', 'message' => 'HTTP 429']],
        ]);
    }

    public function testACompletePageIsReturned(): void
    {
        $items = $this->pages([
            ['value' => [['id' => 'one']], '@odata.nextLink' => 'https://graph.test/page-2'],
            ['value' => [['id' => 'two']]],
        ]);

        self::assertSame([['id' => 'one'], ['id' => 'two']], $items);
    }

    /** @param list<array<string, mixed>> $pages @return list<array<string, mixed>> */
    private function pages(array $pages): array
    {
        $azure = new class(['clientId' => '11111111-1111-4111-8111-111111111111', 'clientSecret' => 'secret', 'redirectUri' => 'https://example.test/callback']) extends Azure {
            /** @var list<array<string, mixed>> */
            public array $pages = [];

            public function get($ref, &$accessToken, $headers = [], $doNotWrap = false)
            {
                $page = array_shift($this->pages);

                return $page ?? ['error' => ['code' => 'missing-page']];
            }
        };
        $azure->pages = $pages;
        $probe = new class($azure) extends AbstractMicrosoftEntraService {
            public function __construct(Azure $azure)
            {
                $this->oauth2ClientProvider = $azure;
            }

            /** @return list<array<string, mixed>> */
            public function collect(AccessToken $token): array
            {
                return $this->getAllPages($token, 'https://graph.test/start');
            }
        };

        return $probe->collect($this->createMock(AccessToken::class));
    }
}
