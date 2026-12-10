<?php
// A method a class does not have: ClassImpl handed out a trampoline for any name, so is_callable() said true and the
// call ended in a fatal error; a static one crashed (the trampoline was not static and had no scope, and PHP's error
// for a non-static method called statically read scope->name). PHP's own Error now, catchable.

$failed = false;
function check(string $label, $actual, $expected): void
{
    global $failed;
    $ok = $actual === $expected;
    if (!$ok) $failed = true;
    printf("%s %-45s %s\n", $ok ? 'ok    ' : 'FAILED', $label, $ok ? '' : 'got ' . var_export($actual, true));
}

function error(callable|string $call): string
{
    try {
        $call();
        return 'no error';
    } catch (Error $e) {
        return $e->getMessage();
    }
}

$plain = Plain::make();
check('Plain::make() still works', $plain instanceof Plain, true);
check('Plain::nope() throws', error(static fn () => Plain::nope()), 'Call to undefined method Plain::nope()');
check('$plain->nope() throws', error(static fn () => $plain->nope()), 'Call to undefined method Plain::nope()');
check('$plain() throws', error(static fn () => $plain()), 'Object of type Plain is not callable');
check('is_callable("Plain::nope")', is_callable('Plain::nope'), false);
check('is_callable([$plain, "nope"])', is_callable([$plain, 'nope']), false);
check('is_callable($plain)', is_callable($plain), false);

// a class extended from PHP userland keeps its own magic methods
class Sub extends Plain
{
    public function __invoke() { return 'sub invoke'; }
    public function __call($name, $arguments) { return 'sub call ' . $name; }
    public static function __callStatic($name, $arguments) { return 'sub callStatic ' . $name; }
}
$sub = new Sub();
check('$sub() reaches its PHP __invoke', $sub(), 'sub invoke');
check('is_callable($sub)', is_callable($sub), true);
check('$sub->nope() reaches its PHP __call', $sub->nope(), 'sub call nope');
check('Sub::nope() reaches its PHP __callStatic', Sub::nope(), 'sub callStatic nope');

$magic = new Magic();
check('Magic::known() reaches __callStatic', Magic::known(), 'callStatic known');
check('$magic->known() reaches __call', $magic->known(), 'call');
check('$magic() reaches __invoke', $magic(), 'invoke');
check('is_callable("Magic::known")', is_callable('Magic::known'), true);
check('is_callable($magic)', is_callable($magic), true);
check('$magic->nope() throws', error(static fn () => $magic->nope()), 'Call to undefined method Magic::nope()');

check('call_user_func("Magic::known")', call_user_func('Magic::known'), 'callStatic known');
check('is_callable([$magic, "known"]) from outside', is_callable([$magic, 'known']), true);
check('call_user_func([$magic, "known"])', call_user_func([$magic, 'known']), 'call');
check('an overloaded __call() counts', (new Overloaded())->known(), 'call known');

// from inside an object of the class, parent::/self:: go to __call() with that object, as PHP's own
// get_static_method_fallback() does, and only otherwise to __callStatic()
class SubMagic extends Magic
{
    public function viaParent() { return parent::known(); }
    public static function viaStatic() { return parent::known(); }
}
class SubCallOnly extends CallOnly
{
    public function viaParent() { return parent::known(); }
    public function viaSelf() { return self::other(); }
}
check('parent::known() from $this reaches __call', (new SubMagic())->viaParent(), 'call');
check('parent::known() without $this reaches __callStatic', SubMagic::viaStatic(), 'callStatic known');
check('parent::known() of a __call()-only class', (new SubCallOnly())->viaParent(), 'call known');
// shortcut: self:: names the PHP subclass, which does not inherit the C++ class's get_static_method
// (zend_inheritance.c never copies it), so PHP's own lookup answers and knows no __call(); as on
// master. Reaching it would need __call() registered as a PHP method of the class
check('self::other() of a PHP subclass does not reach __call', error(static fn () => (new SubCallOnly())->viaSelf()), 'Call to undefined method SubCallOnly::other()');
check('CallOnly::known() without $this throws', error(static fn () => CallOnly::known()), 'Call to undefined method CallOnly::known()');

// the trampolines take a reference to the name: a name built at run time (refcounted, as the
// literals of ionCube-encoded scripts are) stays intact after the lookups, and nothing leaks
$name = str_repeat('kno', 1) . 'wn';
$before = memory_get_usage();
for ($i = 0; $i < 10000; $i++) {
    is_callable([$magic, $name]);
    is_callable('Magic::' . $name);
    method_exists($magic, $name);
    $magic->$name();
    Magic::$name();
}
$blocks = array_map(static fn (int $i): string => str_repeat(chr(65 + $i % 26), 4) . $i, range(1, 200));
check('a runtime name stays intact', $name, 'known');
check('no memory grows over 10000 lookups', memory_get_usage() - $before < 100000, true);

exit($failed ? 1 : 0);
