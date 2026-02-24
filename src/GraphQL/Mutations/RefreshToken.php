<?php

namespace Joselfonseca\LighthouseGraphQLPassport\GraphQL\Mutations;

use GraphQL\Type\Definition\ResolveInfo;
use Joselfonseca\LighthouseGraphQLPassport\Events\UserRefreshedToken;
use Laravel\Passport\Passport;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

/**
 * Class RefreshToken.
 */
class RefreshToken extends BaseAuthResolver
{
    /**
     * @param  $rootValue
     * @param  array  $args
     * @param  \Nuwave\Lighthouse\Support\Contracts\GraphQLContext|null  $context
     * @param  \GraphQL\Type\Definition\ResolveInfo|null  $resolveInfo
     * @return array
     *
     * @throws \Exception
     */
    public function resolve($rootValue, array $args, ?GraphQLContext $context = null, ?ResolveInfo $resolveInfo = null)
    {
        $credentials = $this->buildCredentials($args, 'refresh_token');

        $response = $this->makeRequest($credentials);

        // let's get the user id from the new Access token so we can emit an event
        $userId = $this->parseToken($response['access_token']);

        $model = $this->makeAuthModelInstance();

        $user = $model->findOrFail($userId);

        event(new UserRefreshedToken($user));

        return $response;
    }

    /**
     * @param  $accessToken
     * @return false|mixed
     */
    public function parseToken($accessToken)
    {
        $publicKeyPath = Passport::keyPath('oauth-public.key');

        if (! file_exists($publicKeyPath)) {
            return false;
        }

        $publicKeyContents = file_get_contents($publicKeyPath);

        $signer = new Sha256();

        $config = Configuration::forSymmetricSigner(
            $signer,
            InMemory::plainText('empty', 'empty')
        );

        $config->setValidationConstraints(
            new SignedWith($signer, InMemory::plainText($publicKeyContents))
        );

        try {
            $token = $config->parser()->parse((string) $accessToken);
        } catch (\Throwable $e) {
            return false;
        }

        return $token->claims()->get('sub');
    }
}
