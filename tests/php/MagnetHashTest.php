<?php

$_ENV['RU_PROFILE_PATH'] = sys_get_temp_dir() . '/rutorrent-magnet-hash-test-' . getmypid();

require_once(__DIR__ . '/TestCase.php');
require_once(__DIR__ . '/../../php/rtorrent.php');

/**
 * A magnet's btih is the info hash as 40 hex digits or as 32 base32
 * characters. rTorrent::sendMagnet() decodes the base32 form with
 * Decode::base32decode() and answers the hash it loads, so a character
 * outside the base32 alphabet has to refuse the magnet rather than read as
 * zero bits and name a torrent that does not exist.
 */
class MagnetHashSettings extends rTorrentSettings
{
    public function correctDirectory(&$dir, $resolve_links = false)
    {
        return true;
    }
}

class MagnetHashTest extends TestCase
{
    /** The base32 form of the hash HEX. */
    public const BASE32 = 'CEJBGFAVCYLRQGI2DMOB2HQ7EAQSEIZE';
    public const HEX = '1112131415161718191A1B1C1D1E1F2021222324';

    private $base;
    private $logFile;
    private $previousSettings;

    public function setUp()
    {
        $this->base = $_ENV['RU_PROFILE_PATH'];
        @mkdir($this->base, 0700, true);
        $this->logFile = $this->base . '/rpc.log';

        $reflection = new ReflectionClass('MagnetHashSettings');
        $settings = $reflection->newInstanceWithoutConstructor();
        $settings->iVersion = 0x904;
        $settings->apiVersion = 0;
        $settings->aliases = [];
        $settings->directory = $this->base;

        $property = new ReflectionProperty('rTorrentSettings', 'theSettings');
        if (PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
        $this->previousSettings = $property->getValue();
        $property->setValue(null, $settings);

        // A request this test sends goes to a closed port on the loopback,
        // and the call log shows whether one was sent.
        $GLOBALS['scgi_host'] = '127.0.0.1';
        $GLOBALS['scgi_port'] = 1;
        $GLOBALS['rpcTimeOut'] = 1;
        $GLOBALS['rpcLogCalls'] = true;
        $GLOBALS['rpcLogFaults'] = false;
        $GLOBALS['log_file'] = $this->logFile;
        $GLOBALS['profileMask'] = 0600;
        $GLOBALS['topDirectory'] = '/';
    }

    public function tearDown()
    {
        $property = new ReflectionProperty('rTorrentSettings', 'theSettings');
        if (PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
        $property->setValue(null, $this->previousSettings);

        foreach (glob($this->base . '/*') as $path) {
            @unlink($path);
        }
        @rmdir($this->base);
    }

    public function testBase32DecodesToTheHexHash()
    {
        $this->assertEquals(self::HEX, Decode::base32decode(self::BASE32), 'the 32 characters are the 20 bytes of the hash');
        $this->assertEquals(self::HEX, Decode::base32decode(strtolower(self::BASE32)), 'lower case reads the same');
    }

    public function testACharacterOutsideTheAlphabetIsRefused()
    {
        foreach (['0', '1', '8', '9', '!'] as $char) {
            $this->assertTrue(
                Decode::base32decode(substr(self::BASE32, 0, 31) . $char) === false,
                "'{$char}' is not a base32 digit",
            );
        }
    }

    public function testAMagnetWithAnInvalidHashSendsNothing()
    {
        $this->takeLog();
        $result = rTorrent::sendMagnet('magnet:?xt=urn:btih:' . substr(self::BASE32, 0, 31) . '0', true, true, null, null);
        $this->assertTrue($result === false, 'the magnet is refused');
        $this->assertEquals('', $this->takeLog(), 'and nothing is sent to rtorrent');
    }

    public function testAMagnetWithPaddingSendsNothing()
    {
        $this->takeLog();
        $result = rTorrent::sendMagnet('magnet:?xt=urn:btih:' . substr(self::BASE32, 0, 31) . '=', true, true, null, null);
        $this->assertTrue($result === false, 'a btih has no padding');
        $this->assertEquals('', $this->takeLog(), 'and nothing is sent to rtorrent');
    }

    public function testAMagnetWithA40CharacterHashThatIsNotHexSendsNothing()
    {
        $this->takeLog();
        $result = rTorrent::sendMagnet('magnet:?xt=urn:btih:' . substr(self::HEX, 0, 39) . 'G', true, true, null, null);
        $this->assertTrue($result === false, 'the magnet is refused');
        $this->assertEquals('', $this->takeLog(), 'and nothing is sent to rtorrent');
    }

    public function testAMagnetWithAValidHashIsSent()
    {
        $this->takeLog();
        rTorrent::sendMagnet('magnet:?xt=urn:btih:' . self::BASE32, true, true, null, null);
        $this->assertTrue(strpos($this->takeLog(), 'load_start') !== false, 'the load is sent');
    }

    private function takeLog()
    {
        $log = file_exists($this->logFile) ? file_get_contents($this->logFile) : '';
        @unlink($this->logFile);
        return $log;
    }
}
