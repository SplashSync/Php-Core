<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\Core\Components\SOAP;

use Exception;
use SoapClient;
use SoapServer;
use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplServices;
use Splash\Core\Interfaces\CommunicationInterface;

/**
 * Communication Interface Class for PHP SOAP Webservice
 */
class SOAPInterface implements CommunicationInterface
{
    /**
     * @var string
     */
    protected string $location;

    /**
     * @var string
     */
    protected string $uri;

    /**
     * @var array
     */
    protected array $options;

    /**
     * Hash of the options the current client was built with
     *
     * The client is kept alive as long as the options are unchanged, so the
     * sequential calls of a process share one connection: the HTTP keep-alive
     * of the SOAP client only pays when the same client is reused.
     *
     * It also avoids leaking sockets on PHP < 8.3.24 / 8.4.11, where a destroyed
     * SoapClient never closed its connection (php-src GH-18990).
     *
     * @var string
     */
    protected string $clientHash = "";

    /**
     * @var SoapClient
     */
    protected SoapClient $client;

    /**
     * @var SoapServer
     */
    protected SoapServer $server;

    //====================================================================//
    // WEBSERVICE CLIENT SIDE
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    public function buildClient(string $targetUrl, ?string $httpUser = null, ?string $httpPwd = null): self
    {
        //====================================================================//
        // Store Target Url
        $this->location = $targetUrl;

        //====================================================================//
        // Store Client Url
        $this->uri = Splash::input('SERVER_NAME')
                ?: Splash::configuration()->WsHost
        ;

        //====================================================================//
        // Build Options Array
        $this->options = array(
            'location' => $targetUrl,
            'uri' => $this->uri,
            'connection_timeout' => Splash::configuration()->WsTimout,
            'exceptions' => false,
        );

        //====================================================================//
        // FIX Socket Timeout if necessary
        if (ini_get('default_socket_timeout') < Splash::configuration()->WsTimout) {
            ini_set('default_socket_timeout', (string) (Splash::configuration()->WsTimout + 1));
        }

        //====================================================================//
        // Complete Options with Http Auth if Needed
        if (is_scalar($httpUser) && !empty($httpUser) && is_scalar($httpPwd) && !empty($httpPwd)) {
            $this->options["login"] = $httpUser;
            $this->options["password"] = $httpPwd;
        }

        //====================================================================//
        // Reuse Current Soap Client if Options are Unchanged
        $hash = md5(serialize($this->options));
        if (isset($this->client) && ($hash === $this->clientHash)) {
            return $this;
        }

        //====================================================================//
        // Build Generic Soap Client
        $this->client = new SoapClient(null, $this->options);
        $this->clientHash = $hash;

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function call(string $service, array $data): ?string
    {
        //====================================================================//
        // Log Call Information in debug buffer
        Splash::log()->deb("[SOAP] Call Url= '".$this->location."' Service='".$service."'");

        //====================================================================//
        // Execute Php SOAP Call
        try {
            $response = $this->client->__soapCall($service, $data);
        } catch (Exception $exception) {
            $response = $exception;
        }
        //====================================================================//
        // Decode & Store Generic SOAP Errors if present
        if ($response instanceof Exception) {
            //====================================================================//
            //  Debug Information
            Splash::log()->deb('[SOAP] Fault Details= '.$response->getTraceAsString());

            //====================================================================//
            //  Error Message
            return Splash::log()->errNull('ErrWsNuSOAPFault', $response->getCode(), $response->getMessage());
        }

        return is_scalar($response) ? (string) $response : null;
    }

    //====================================================================//
    // WEBSERVICE SERVER SIDE
    //====================================================================//

    /**
     * {@inheritdoc}
     */
    public function buildServer(): void
    {
        //====================================================================//
        // Initialize Php SOAP Server Class
        $this->server = new SoapServer(null, array(
            'uri' => Splash::input('REQUEST_URI'),
        ));
        //====================================================================//
        // Register a method available for clients
        $this->server->addFunction(SplServices::PING);         // Check Slave Availability
        $this->server->addFunction(SplServices::CONNECT);      // Verify Connection Parameters
        $this->server->addFunction(SplServices::ADMIN);        // Administrative requests
        $this->server->addFunction(SplServices::OBJECTS);      // Main Object management requests
        $this->server->addFunction(SplServices::FILE);         // Files management requests
        $this->server->addFunction(SplServices::WIDGETS);      // Information requests
        $this->server->addFunction(SplServices::AI_TOOLS);     // Tools requests
    }

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        if (isset($this->server)) {
            $this->server->handle((string) file_get_contents('php://input'));
        }
    }

    /**
     * {@inheritdoc}
     */
    public function fault(array $error): void
    {
        //====================================================================//
        // Prepare Fault Message.
        $content = 'SOAP call: service died unexpectedly!! ';
        $content .= $error['message'].' on File '.$error['file'].' Line '.$error['line'];
        //====================================================================//
        // Log Fault Details In SOAP Structure.
        $this->server->fault($error['type'], $content);
    }
}
