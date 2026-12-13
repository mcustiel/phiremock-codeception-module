<?php

use GuzzleHttp\Client;
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;
use Mcustiel\Phiremock\Domain\Expectation;

class ListExpectationsCest
{
    /** @var Client */
    private $guzzle;

    public function _before(AcceptanceTester $I)
    {
        $this->guzzle = new Client(
            [
                'base_uri'    => 'http://localhost:18080',
                'http_errors' => false
            ]
        );
    }

    public function listExpectationsFromRemoteServiceReturnsTheConfiguredExpectation(AcceptanceTester $I): void
    {
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on(
                A::getRequest()->andUrl(Is::equalTo('/list-expectations'))
            )->then(
                Respond::withStatusCode(203)->andBody('listed')
            )
        );

        $expectations = $I->listExpectationsFromRemoteService();

        $I->assertIsArray($expectations);
        $I->assertContainsOnlyInstancesOf(Expectation::class, $expectations);
        $matching = $this->expectationsWithUrl($expectations, '/list-expectations');
        $I->assertCount(1, $matching);

        $listedExpectation = $matching[0];
        $conditions = $listedExpectation->getRequest();
        $I->assertTrue($conditions->hasMethod());
        $I->assertSame('GET', $conditions->getMethod()->getValue()->asString());
        $I->assertTrue($conditions->hasUrl());
        $I->assertSame('isEqualTo', $conditions->getUrl()->getMatcher()->getName());
        $I->assertSame('/list-expectations', $conditions->getUrl()->getValue()->asString());

        $response = $listedExpectation->getResponse();
        $I->assertTrue($response->isHttpResponse());
        $I->assertSame(203, $response->getStatusCode()->asInt());
        $I->assertTrue($response->hasBody());
        $I->assertSame('listed', $response->getBody()->asString());
    }

    /**
     * @param Expectation[] $expectations
     *
     * @return Expectation[]
     */
    private function expectationsWithUrl(array $expectations, string $url): array
    {
        return array_values(
            array_filter(
                $expectations,
                static function (Expectation $expectation) use ($url): bool {
                    return $expectation->getRequest()->hasUrl()
                        && $expectation->getRequest()->getUrl()->getValue()->asString() === $url;
                }
            )
        );
    }
}
