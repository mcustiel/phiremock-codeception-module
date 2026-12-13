<?php

use GuzzleHttp\Client;
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;

class ExtraConnectionsCest
{
    /** @var Client */
    private $guzzle;

    /** @var Client */
    private $guzzleSecure;

    public function _before(AcceptanceTester $I)
    {
        $this->guzzle = new Client(
            [
                'base_uri'    => 'http://localhost:18080',
                'http_errors' => false
            ]
        );
        $this->guzzleSecure = new Client(
            [
                'base_uri'    => 'https://127.0.0.1:18081',
                'http_errors' => false,
                'verify'      => false,
            ]
        );
    }

    public function dummyExtraConnectionReceivesRequests(AcceptanceTester $I): void
    {
        $connection = $I->takeConnection('dummy');
        $I->assertNotSame($I->takeConnection('default'), $connection, 'dummy must be a distinct connection');
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/extra-connection/dummy'));

        $connection->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(
                Respond::withStatusCode(203)->andBody('I am the dummy connection')
            )
        );

        $response = $this->guzzle->get('/extra-connection/dummy');

        $I->assertSame(203, $response->getStatusCode());
        $I->assertSame('I am the dummy connection', (string) $response->getBody());
        $connection->seeRemoteServiceReceived(1, $requestBuilder);
    }

    public function secureExtraConnectionReceivesRequests(AcceptanceTester $I): void
    {
        $connection = $I->takeConnection('secure');
        $I->assertNotSame($I->takeConnection('default'), $connection, 'secure must be a distinct connection');
        $connection->haveACleanSetupInRemoteService();
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/extra-connection/secure'));

        $connection->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(
                Respond::withStatusCode(203)->andBody('I am the secure connection')
            )
        );

        $response = $this->guzzleSecure->get('/extra-connection/secure');

        $I->assertSame(203, $response->getStatusCode());
        $I->assertSame('I am the secure connection', (string) $response->getBody());
        $connection->seeRemoteServiceReceived(1, $requestBuilder);
    }
}
