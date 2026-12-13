<?php

use GuzzleHttp\Client;
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;

class ClearRequestsCest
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

    public function clearRequestsInRemoteServiceClearsRecordedRequestsAndPreservesExpectations(AcceptanceTester $I): void
    {
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/clear-requests'));
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(
                Respond::withStatusCode(203)->andBody('expectation survives clear requests')
            )
        );

        $firstResponse = $this->guzzle->get('/clear-requests');
        $I->assertSame(203, $firstResponse->getStatusCode());
        $I->assertSame('expectation survives clear requests', (string) $firstResponse->getBody());
        $I->seeRemoteServiceReceived(1, $requestBuilder);
        $I->assertCount(1, $I->grabRequestsMadeToRemoteService($requestBuilder));

        $I->clearRequestsInRemoteService();

        $I->seeRemoteServiceReceived(0, $requestBuilder);
        $I->assertCount(0, $I->grabRequestsMadeToRemoteService($requestBuilder));

        $secondResponse = $this->guzzle->get('/clear-requests');
        $I->assertSame(203, $secondResponse->getStatusCode());
        $I->assertSame('expectation survives clear requests', (string) $secondResponse->getBody());
        $I->seeRemoteServiceReceived(1, $requestBuilder);
    }
}
