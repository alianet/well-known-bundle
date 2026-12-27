<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnownClient\Discovery\AtprotoDiscovery;
use Alianet\WellKnownClient\Discovery\ChangePasswordDiscovery;
use Alianet\WellKnownClient\Discovery\DavDiscovery;
use Alianet\WellKnownClient\Discovery\MtaStsDiscovery;
use Alianet\WellKnownClient\Discovery\OAuthResourceDiscovery;
use Alianet\WellKnownClient\Discovery\OAuthServerDiscovery;
use Alianet\WellKnownClient\Discovery\OpenIdDiscovery;
use Alianet\WellKnownClient\Discovery\WebFingerDiscovery;
use Alianet\WellKnownClient\Reader\AppleAssociationReader;
use Alianet\WellKnownClient\Reader\AssetLinksReader;
use Alianet\WellKnownClient\Reader\JwksReader;
use Alianet\WellKnownClient\Reader\SecurityTxtReader;
use Alianet\WellKnownClient\Reader\WellKnownReader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class ClientConsumer
{
    public function __construct(
        public WellKnownReader $reader,
        public SecurityTxtReader $security,
        public AssetLinksReader $assetLinks,
        public AppleAssociationReader $apple,
        public JwksReader $jwks,
        public OpenIdDiscovery $openId,
        public OAuthServerDiscovery $server,
        public OAuthResourceDiscovery $resource,
        public WebFingerDiscovery $webFinger,
        public ChangePasswordDiscovery $password,
        public AtprotoDiscovery $atproto,
        public MtaStsDiscovery $mail,
        #[Autowire(service: 'well_known.client.caldav')]
        public DavDiscovery $calendar,
        #[Autowire(service: 'well_known.client.carddav')]
        public DavDiscovery $contacts,
    ) {}
}
