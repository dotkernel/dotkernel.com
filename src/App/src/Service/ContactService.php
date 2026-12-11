<?php

declare(strict_types=1);

namespace Light\App\Service;

use Dot\DependencyInjection\Attribute\Inject;
use Dot\Mail\Service\MailServiceInterface;
use Laminas\Validator\EmailAddress;
use Laminas\Validator\NotEmpty;
use Light\App\Enum\ContactTopicEnum;
use Psr\Log\LoggerInterface;
use Throwable;

use function file_get_contents;
use function htmlspecialchars;
use function http_build_query;
use function in_array;
use function is_array;
use function is_scalar;
use function is_string;
use function json_decode;
use function nl2br;
use function sprintf;
use function stream_context_create;
use function trim;

use const ENT_QUOTES;

/**
 * @phpstan-type ContactData array{
 *     topic: string,
 *     name: string,
 *     email: string,
 *     company: string,
 *     stack: string,
 *     message: string,
 *     query: string,
 * }
 */
class ContactService
{
    private const string TURNSTILE_ACTION = 'contact';

    private const array REQUIRED_FIELDS = [
        'name'    => 'Name',
        'email'   => 'Work email',
        'message' => 'Message',
    ];

    private const array RESERVED_FIELDS = [
        'topic',
        'name',
        'email',
        'company',
        'stack',
        'message',
        'contact',
        'cf-turnstile-response',
    ];

    /**
     * @param array{site_key: string, secret_key: string, hostname: string} $turnstile
     */
    #[Inject(
        'dot-mail.service.contact',
        'dot-log.default_logger',
        'config.turnstile',
    )]
    public function __construct(
        private readonly MailServiceInterface $mailService,
        private readonly LoggerInterface $logger,
        private readonly array $turnstile = ['site_key' => '', 'secret_key' => '', 'hostname' => ''],
    ) {
    }

    public function turnstileSiteKey(): string
    {
        return $this->turnstile['secret_key'] !== '' ? $this->turnstile['site_key'] : '';
    }

    public function verifyTurnstile(string $token, string $remoteIp): bool
    {
        $hasSiteKey   = $this->turnstile['site_key'] !== '';
        $hasSecretKey = $this->turnstile['secret_key'] !== '';
        if (! $hasSiteKey && ! $hasSecretKey) {
            // Turnstile is turned off on purpose, for example in local development.
            return true;
        }

        if (! $hasSiteKey || ! $hasSecretKey) {
            // Only one key is set: the config is wrong. Reject the message, so that
            // the captcha does not pass without a check, and tell the operator.
            $this->logger->error(
                'Turnstile is configured with only one key. Set both turnstile.site_key and turnstile.secret_key.'
            );

            return false;
        }

        if ($token === '') {
            return false;
        }

        $data = [
            'secret'   => $this->turnstile['secret_key'],
            'response' => $token,
        ];
        if ($remoteIp !== '') {
            $data['remoteip'] = $remoteIp;
        }

        $response = $this->siteverify($data);
        if ($response === null) {
            return false;
        }

        $validation = json_decode($response, true);
        if (! is_array($validation) || ($validation['success'] ?? false) !== true) {
            return false;
        }

        if (($validation['metadata']['result_with_testing_key'] ?? false) === true) {
            return true;
        }

        $hostname = $this->turnstile['hostname'];

        return ($validation['action'] ?? null) === self::TURNSTILE_ACTION
            && ($hostname === '' || ($validation['hostname'] ?? null) === $hostname);
    }

    /**
     * @param array<array-key, mixed> $source
     * @return array<string, string>
     */
    public static function extractQuery(array $source): array
    {
        $params = [];
        foreach ($source as $param => $value) {
            if (is_string($param) && ! in_array($param, self::RESERVED_FIELDS, true) && is_scalar($value)) {
                $params[$param] = (string) $value;
            }
        }

        return $params;
    }

    /**
     * @return ContactData
     */
    public function normalize(mixed $parsedBody): array
    {
        $raw = is_array($parsedBody) ? $parsedBody : [];

        return [
            'topic'   => ContactTopicEnum::tryFrom($this->stringValue($raw, 'topic'))->value ?? '',
            'name'    => $this->stringValue($raw, 'name'),
            'email'   => $this->stringValue($raw, 'email'),
            'company' => $this->stringValue($raw, 'company'),
            'stack'   => $this->stringValue($raw, 'stack'),
            'message' => $this->stringValue($raw, 'message'),
            'query'   => http_build_query(self::extractQuery($raw)),
        ];
    }

    /**
     * @param ContactData $data
     * @return array<string, string>
     */
    public function validate(array $data): array
    {
        $errors   = [];
        $notEmpty = new NotEmpty();

        foreach (self::REQUIRED_FIELDS as $field => $label) {
            if (! $notEmpty->isValid($data[$field])) {
                $errors[$field] = $label . ' is required.';
            }
        }

        if ($data['email'] !== '' && ! (new EmailAddress())->isValid($data['email'])) {
            $errors['email'] = 'Enter a valid email address.';
        }

        return $errors;
    }

    /**
     * @param ContactData $data
     */
    public function send(array $data, string $ipAddress = ''): bool
    {
        $this->mailService->getMessage()->setReplyTo($data['email'], $data['name']);
        $this->mailService->setSubject('New contact form submission on dotkernel.com');
        $this->mailService->setBody($this->buildBody($data, $ipAddress));

        try {
            $result = $this->mailService->send();
        } catch (Throwable $exception) {
            $this->logger->error('Contact form email could not be sent: {message}', [
                'message'   => $exception->getMessage(),
                'exception' => $exception,
            ]);

            return false;
        }

        if (! $result->isValid()) {
            $this->logger->error('Contact form email could not be sent: {message}', [
                'message' => $result->getMessage(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * @param array<string, string> $data
     */
    protected function siteverify(array $data): ?string
    {
        $options = [
            'http' => [
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
                'timeout' => 5,
            ],
        ];

        $context  = stream_context_create($options);
        $response = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);

        return $response === false ? null : $response;
    }

    /**
     * @param array<array-key, mixed> $raw
     */
    private function stringValue(array $raw, string $key): string
    {
        $value = $raw[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param ContactData $data
     */
    private function buildBody(array $data, string $ipAddress): string
    {
        $rows = [
            'Topic'         => ContactTopicEnum::tryFrom($data['topic'])?->label() ?? '',
            'Name'          => $data['name'],
            'Work email'    => $data['email'],
            'Company'       => $data['company'],
            'Current stack' => $data['stack'],
            'Message'       => $data['message'],
            'Query params'  => $data['query'],
            'IP address'    => $ipAddress,
        ];

        $html = '';
        foreach ($rows as $label => $value) {
            if ($value === '') {
                continue;
            }

            $html .= sprintf(
                '<p><strong>%s:</strong><br>%s</p>',
                htmlspecialchars($label, ENT_QUOTES),
                nl2br(htmlspecialchars($value, ENT_QUOTES))
            );
        }

        return $html;
    }
}
