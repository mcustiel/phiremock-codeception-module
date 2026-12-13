<?php

use Codeception\Exception\ModuleException;
use GuzzleHttp\Client;
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;

class ModuleMethodsCest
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

    public function dontExpectRequestsInRemoteServiceClearsExpectationsAndCounter(AcceptanceTester $I): void
    {
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/module/dont-expect'));
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(
                Respond::withStatusCode(200)->andBody('still configured')
            )
        );

        $response = $this->guzzle->get('/module/dont-expect');
        $I->assertSame(200, $response->getStatusCode());
        $I->seeRemoteServiceReceived(1, $requestBuilder);

        $I->dontExpectRequestsInRemoteService();

        $I->seeRemoteServiceReceived(0, $requestBuilder);
        $response = $this->guzzle->get('/module/dont-expect');
        $I->assertSame(404, $response->getStatusCode());
    }

    public function haveCleanScenariosInRemoteServiceResetsScenarioState(AcceptanceTester $I): void
    {
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on(
                A::getRequest()
                    ->andUrl(Is::equalTo('/module/scenario'))
                    ->andScenarioState('moduleScenario', 'moduleScenarioState')
            )->then(
                Respond::withStatusCode(200)->andBody('scenario state reached')
            )
        );

        $I->setScenarioState('moduleScenario', 'moduleScenarioState');
        $response = $this->guzzle->get('/module/scenario');
        $I->assertSame(200, $response->getStatusCode());

        $I->haveCleanScenariosInRemoteService();

        $response = $this->guzzle->get('/module/scenario');
        $I->assertSame(404, $response->getStatusCode());

        $I->setScenarioState('moduleScenario', 'moduleScenarioState');
        $response = $this->guzzle->get('/module/scenario');
        $I->assertSame(200, $response->getStatusCode());
        $I->assertSame('scenario state reached', (string) $response->getBody());
    }

    public function takeConnectionWithUnknownNameThrowsInvalidArgumentException(AcceptanceTester $I): void
    {
        $I->expectThrowable(\InvalidArgumentException::class, function () use ($I) {
            $I->takeConnection('unknown');
        });
    }

    public function takeConnectionOnAnExtraConnectionThrowsModuleException(AcceptanceTester $I): void
    {
        $I->expectThrowable(ModuleException::class, function () use ($I) {
            $I->takeConnection('dummy')->takeConnection('default');
        });
    }

    public function seeRemoteServiceReceivedThrowsWhenTheCountDoesNotMatch(AcceptanceTester $I): void
    {
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/module/count'));
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(Respond::withStatusCode(200))
        );

        $this->guzzle->get('/module/count');
        $I->seeRemoteServiceReceived(1, $requestBuilder);

        $I->expectThrowable(\Exception::class, function () use ($I, $requestBuilder) {
            $I->seeRemoteServiceReceived(2, $requestBuilder);
        });
    }

    public function deprecatedDidNotReceiveRequestsInRemoteServiceResetsTheCounter(AcceptanceTester $I): void
    {
        $requestBuilder = A::getRequest()->andUrl(Is::equalTo('/module/deprecated'));
        $I->expectARequestToRemoteServiceWithAResponse(
            Phiremock::on($requestBuilder)->then(Respond::withStatusCode(200))
        );

        $this->guzzle->get('/module/deprecated');
        $I->seeRemoteServiceReceived(1, $requestBuilder);

        $I->didNotReceiveRequestsInRemoteService();

        $I->seeRemoteServiceReceived(0, $requestBuilder);
        $response = $this->guzzle->get('/module/deprecated');
        $I->assertSame(200, $response->getStatusCode());
    }
}
