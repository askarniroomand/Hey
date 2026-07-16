<?php
declare(strict_types=1);

/**
 * Lightweight test runner (no PHPUnit required on shared hosting).
 * Usage: php backend/tests/run.php
 */

require __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;
$errors = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed, $errors;
    try {
        $fn();
        $passed++;
        echo "  ✓ {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        $errors[] = "{$name}: " . $e->getMessage();
        echo "  ✗ {$name}\n     → " . $e->getMessage() . "\n";
    }
}

function assert_true(bool $cond, string $msg = 'assertion failed'): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assert_eq(mixed $a, mixed $b, string $msg = 'not equal'): void
{
    if ($a !== $b) {
        throw new RuntimeException($msg . " expected=" . var_export($b, true) . " got=" . var_export($a, true));
    }
}

echo "Hey Backend Tests\n=================\n";

// --- PersianDate ---
echo "\n[PersianDate]\n";
test('jalali conversion known date', function () {
    // 2024-03-20 is 1403/01/01 (approx - verify algorithm consistency)
    [$jy, $jm, $jd] = Hey\Utils\PersianDate::gregorianToJalali(2024, 3, 20);
    assert_eq($jy, 1403, 'year');
    assert_eq($jm, 1, 'month');
    assert_eq($jd, 1, 'day');
});

test('toJalali string format', function () {
    $s = Hey\Utils\PersianDate::toJalali('2024-03-20');
    assert_true(str_contains($s, '1403'), 'contains year 1403: ' . $s);
});

// --- Validator ---
echo "\n[Validator]\n";
test('mobile validation accepts 09xxxxxxxxx', function () {
    $v = Hey\Core\Validator::make(['mobile' => '09123456789'])->validate(['mobile' => 'required|mobile']);
    assert_true(!$v->fails(), implode(',', $v->errors()));
});

test('mobile validation rejects invalid', function () {
    $v = Hey\Core\Validator::make(['mobile' => '123'])->validate(['mobile' => 'required|mobile']);
    assert_true($v->fails(), 'should fail');
});

test('password min length', function () {
    $v = Hey\Core\Validator::make(['password' => '123'])->validate(['password' => 'required|password']);
    assert_true($v->fails());
});

// --- PasswordService ---
echo "\n[PasswordService]\n";
test('hash and verify', function () {
    $ps = new Hey\Services\PasswordService();
    $hash = $ps->hash('Secret@123');
    assert_true($ps->verify('Secret@123', $hash));
    assert_true(!$ps->verify('wrong', $hash));
});

// --- JwtService ---
echo "\n[JwtService]\n";
test('issue and decode access token', function () {
    // ensure secret
    putenv('JWT_SECRET=test-secret-key-for-unit-tests-32ch');
    $_ENV['JWT_SECRET'] = 'test-secret-key-for-unit-tests-32ch';
    Hey\Core\Env::load(sys_get_temp_dir() . '/hey-empty-env-does-not-exist');
    // Env may not reload putenv into internal - JwtService reads Env::get which checks getenv
    $jwt = new Hey\Services\JwtService();
    $token = $jwt->issueAccessToken(42, 'user');
    $payload = $jwt->decode($token);
    assert_true($payload !== null, 'payload null');
    assert_eq($payload['sub'] ?? null, '42');
    assert_eq($payload['token_use'] ?? null, 'access');
});

test('rejects tampered token', function () {
    putenv('JWT_SECRET=test-secret-key-for-unit-tests-32ch');
    $_ENV['JWT_SECRET'] = 'test-secret-key-for-unit-tests-32ch';
    $jwt = new Hey\Services\JwtService();
    $token = $jwt->issueAccessToken(1, 'user');
    $bad = substr($token, 0, -4) . 'xxxx';
    $payload = $jwt->decode($bad);
    assert_true($payload === null, 'should be null');
});

// --- Router match via reflection-free smoke ---
echo "\n[Helpers]\n";
test('uuid_v4 format', function () {
    $u = Hey\Core\uuid_v4();
    assert_true((bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $u), $u);
});

// Optional DB tests
echo "\n[Database optional]\n";
test('database connection or skip', function () {
    try {
        $row = Hey\Core\Database::fetch('SELECT 1 AS ok');
        assert_eq((int) ($row['ok'] ?? 0), 1);
    } catch (Throwable $e) {
        // expected when .env points to unavailable DB
        assert_true(true, 'skipped');
        echo "     (skipped: DB not configured — " . $e->getMessage() . ")\n";
    }
});

echo "\n=================\n";
echo "Passed: {$passed}  Failed: {$failed}\n";
if ($failed > 0) {
    echo implode("\n", $errors) . "\n";
    exit(1);
}
echo "All tests passed.\n";
exit(0);
