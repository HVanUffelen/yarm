<?php

namespace Yarm\Yarm\Support;

use Throwable;

class ElasticsearchSupport
{
    private const WORKFLOW_CLASS = 'Yarm\\Elasticsearch\\Services\\ElasticsearchWorkflowService';
    private const MODEL_CLASS = 'Yarm\\Elasticsearch\\Models\\Elasticsearch';
    private static array $indexExistsCache = [];

    public static function isEnabled(): bool
    {
        return config('elasticsearch.elasticsearch_present') === true
            && self::isInstalled();
    }

    public static function isAvailable(): bool
    {
        return self::isEnabled()
            && self::configuredIndexExists();
    }

    public static function configuredIndexExists(): bool
    {
        if (!self::isEnabled()) {
            return false;
        }

        $host = config('elasticsearch.scheme', 'http') . '://'
            . config('elasticsearch.host', 'localhost') . ':'
            . config('elasticsearch.port', 9200);
        $index = config('elasticsearch.default_index', 'refs');
        $cacheKey = $host . '/' . $index;

        if (array_key_exists($cacheKey, self::$indexExistsCache)) {
            return self::$indexExistsCache[$cacheKey];
        }

        try {
            $client = \Elasticsearch\ClientBuilder::create()
                ->setHosts([$host])
                ->setBasicAuthentication(
                    config('elasticsearch.user', 'elastic'),
                    config('elasticsearch.pass', 'changeme')
                )
                ->build();

            return self::$indexExistsCache[$cacheKey] = $client->indices()->exists([
                'index' => $index,
            ]) === true;
        } catch (Throwable) {
            return self::$indexExistsCache[$cacheKey] = false;
        }
    }

    public static function isInstalled(): bool
    {
        return class_exists(self::WORKFLOW_CLASS)
            && class_exists(self::MODEL_CLASS);
    }

    public static function workflow(): ?object
    {
        if (!self::isAvailable()) {
            return null;
        }

        try {
            return app(self::WORKFLOW_CLASS);
        } catch (Throwable) {
            return null;
        }
    }

    public static function model(): ?object
    {
        if (!self::isAvailable()) {
            return null;
        }

        $class = self::MODEL_CLASS;

        return class_exists($class) ? new $class() : null;
    }
}
