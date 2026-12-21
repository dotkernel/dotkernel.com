---
title: "dot-user: PHP Object Injection Through the Remember-Me Cookie"
description: "dot-user up to 2.9.3 deserializes the unsigned remember-me cookie with no class limit. An unauthenticated request can delete a writable file. Upgrade to 2.9.4."
author: "Florin Bidirean"
date_published: "2026-12-21"
canonical_url: "https://www.dotkernel.com/security/dot-user-remember-me-cookie-object-injection/"
category: "Security"
language: "en"
---

# dot-user: PHP Object Injection Through the Remember-Me Cookie

## TL;DR

The `AutoLogin` middleware in `dotkernel/dot-user` passes the remember-me cookie to `unserialize()` with no class limit.
The cookie has no signature, so a client can send any serialized value.
In an application that uses this middleware, one unauthenticated request can delete a file that the PHP process can write.
Upgrade to `dotkernel/dot-user` 2.9.4.

Advisory ID: `GHSA-p679-3jp7-px55`.
Type: PHP object injection (CWE-502, deserialization of untrusted data).

## Summary

`Dot\User\Middleware\AutoLogin` reads the `remember` cookie and deserializes it without a class limit.
An unauthenticated request can make PHP create an object of any class that the autoloader can load.
When PHP releases the object, it runs the destructor of that object.

The default dependency set of dot-user 2.9.3 contains a class whose destructor deletes a file.
The attacker controls the path of that file.
Thus one request can delete one file that the PHP process can write.

## Affected versions

| Package              | Affected       | Fixed in |
|----------------------|----------------|----------|
| `dotkernel/dot-user` | 0.1.0 to 2.9.3 | 2.9.4    |

The vulnerable code is present in all releases from 0.1.0 to 2.9.3.
We confirmed the file-deletion effect for the 2.9.3 dependency set only.

## Who is affected

Your application is affected if it uses `Dot\User\Middleware\AutoLogin` as middleware, in the pipeline or on a route.

The library registers a factory for the middleware in `src/ConfigProvider.php`.
It does not add the middleware to a pipeline or to a route.
Thus the library alone is not exploitable.

The vulnerable code runs when these conditions are true:

- The `enable_remember` login option is `true`. This is the default value.
- No user is logged in.
- The request contains a cookie with the configured name. The default name is `remember`.

## Details

The sink is in `src/Middleware/AutoLogin.php`:

```php
$data = @unserialize(base64_decode($cookies[$key]));
```

The cookie has no signature. `src/Service/TokenService.php` writes it as follows:

```php
$cookieData = base64_encode(serialize(['selector' => $token->getSelector(), 'token' => $token->getToken()]));
```

When the cookie contains an object, the next line, `$data['selector']`, throws an `Error`, not an `Exception`.
The `catch (\Exception $e)` block does not catch it, so the request fails.
But PHP runs the destructor of the object, whether or not the code catches the error.

The gadget chain in a default install of 2.9.3 is as follows:

1. `laminas/laminas-captcha` `^2.17` requires `laminas/laminas-recaptcha`.
2. `laminas/laminas-recaptcha` requires `laminas/laminas-http`.
3. The `Laminas\Http\Response\Stream` class in `laminas/laminas-http` calls `unlink($this->streamName)` in `__destruct()`, when `$cleanup` is `true`.
4. A serialized object can set protected properties, so the attacker controls `$streamName` and `$cleanup`.

## Impact

An unauthenticated attacker can delete one file that the PHP process can write with each request.
Examples are a cache file, a session file, an uploaded file or a log file.

Other classes in your application can cause other effects.
The report shows no code execution.

## Resolution

Upgrade `dotkernel/dot-user` to 2.9.4 or later:

```shell
composer require dotkernel/dot-user:^2.9.4
```

If you cannot upgrade immediately, do one of these steps:

- Set the `enable_remember` login option to `false`.
- Remove `Dot\User\Middleware\AutoLogin` from your pipeline and from your routes.

Each step disables automatic login from the remember-me cookie.

To find possible attacks, search your logs for this error message:

```text
Cannot use object of type Laminas\Http\Response\Stream as array
```

Other gadget classes cause a similar message with a different class name.

## Credit

- Reported by [kta1kri](https://github.com/kta1kri).
- Fixed by [SergiuBota1](https://github.com/SergiuBota1).

We publish a report through [our security policy](https://www.dotkernel.com/security/).
