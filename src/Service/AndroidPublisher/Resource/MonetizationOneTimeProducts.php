<?php
/*
 * Copyright © 2026 Appning Lda.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Appning\Service\AndroidPublisher\Resource;

use Appning\Auth\JwtBearerCredentials;
use Appning\Exception as GoogleException;
use Appning\Service;
use Appning\Service\Resource;

/**
 * The "monetization_onetimeproducts" collection of methods.
 */
class MonetizationOneTimeProducts extends Resource
{
    /**
     * Magic method to intercept method calls and handle JWT Bearer authentication.
     *
     * @param string $name Method name
     * @param array $arguments Method arguments
     * @return mixed The decoded response body
     * @throws GoogleException
     */
    public function __call($name, $arguments)
    {
        // Handle batchUpdate with JWT Bearer authentication
        if ($name === 'batchUpdate') {
            return $this->batchUpdate(...$arguments);
        }

        // For other methods, use parent call() method
        return parent::call($name, $arguments);
    }

    /**
     * Batch update one-time products.
     *
     * @param string $packageName The package name of the application.
     * @param array|\Appning\Model $body Request body data. Can be an array or a Model object
     *                                  (e.g., Google\Service\AndroidPublisher\BatchUpdateOneTimeProductsRequest
     *                                  from google/apiclient-services).
     * @param array $optParams Optional parameters
     * @return mixed The decoded response body
     * @throws GoogleException
     */
    private function batchUpdate($packageName, $body, $optParams = [])
    {
        if (empty($packageName)) {
            throw new GoogleException('packageName is required');
        }

        // The client signs the token with these credentials when it sends the request.
        if (!$this->service->getClient()->getCredentials() instanceof JwtBearerCredentials) {
            throw new GoogleException('JWT Bearer credentials are required. Use fromServiceAccountFile() to set credentials.');
        }

        $params = [
            'packageName' => $packageName,
            'postBody' => $body,
        ];

        return parent::call('batchUpdate', [array_merge($params, $optParams)]);
    }
}
