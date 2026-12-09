<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthDummy\Business\Generator;

use DateInterval;
use DateTimeImmutable;
use Generated\Shared\Transfer\AccessTokenRequestTransfer;
use Generated\Shared\Transfer\AccessTokenResponseTransfer;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Spryker\Zed\OauthDummy\OauthDummyConfig;

class AccessTokenGenerator implements AccessTokenGeneratorInterface
{
    /**
     * @var \Spryker\Zed\OauthDummy\OauthDummyConfig
     */
    protected $oauthDummyConfig;

    public function __construct(OauthDummyConfig $oauthDummyConfig)
    {
        $this->oauthDummyConfig = $oauthDummyConfig;
    }

    public function generateAccessToken(
        AccessTokenRequestTransfer $accessTokenRequestTransfer
    ): AccessTokenResponseTransfer {
        /** @var non-empty-string $pathToPrivateKey */
        $pathToPrivateKey = $this->oauthDummyConfig->getPathToPrivateKey();
        /** @var non-empty-string $pathToPublicKey */
        $pathToPublicKey = $this->oauthDummyConfig->getPathToPublicKey();
        /** @var non-empty-string $subject */
        $subject = $this->oauthDummyConfig->getSubject();

        $configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::file($pathToPrivateKey),
            InMemory::file($pathToPublicKey),
        );

        $expiredAt = (new DateTimeImmutable())
            ->add(new DateInterval(sprintf('PT%sS', $this->oauthDummyConfig->getExpiresIn())));

        $tokenBuilder = $configuration->builder()
            ->relatedTo($subject)
            ->issuedAt(new DateTimeImmutable())
            ->expiresAt($expiredAt);

        if ($accessTokenRequestTransfer->getAccessTokenRequestOptions()) {
            if ($accessTokenRequestTransfer->getAccessTokenRequestOptions()->getAudience()) {
                $tokenBuilder = $tokenBuilder->permittedFor($accessTokenRequestTransfer->getAccessTokenRequestOptions()->getAudience());
            }
            if ($accessTokenRequestTransfer->getAccessTokenRequestOptions()->getStoreReference()) {
                /** @var non-empty-string $storeReferenceKey */
                $storeReferenceKey = $this->oauthDummyConfig->getStoreReferenceKey();
                $tokenBuilder = $tokenBuilder->withClaim(
                    $storeReferenceKey,
                    $accessTokenRequestTransfer->getAccessTokenRequestOptions()->getStoreReference(),
                );
            }
        }

        /** @var array<non-empty-string, string> $accessTokenCustomClaims */
        $accessTokenCustomClaims = $this->oauthDummyConfig->getAccessTokenCustomClaims();

        foreach ($accessTokenCustomClaims as $name => $value) {
            $tokenBuilder = $tokenBuilder->withClaim($name, $value);
        }

        $token = $tokenBuilder->getToken($configuration->signer(), $configuration->signingKey());

        return (new AccessTokenResponseTransfer())
            ->setIsSuccessful(true)
            ->setAccessToken($token->toString())
            ->setExpiresAt($token->claims()->get('exp')->getTimestamp());
    }
}
