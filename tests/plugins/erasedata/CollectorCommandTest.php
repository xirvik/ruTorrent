<?php

require_once(__DIR__ . '/../../php/TestCase.php');
require_once(__DIR__ . '/../../../plugins/erasedata/shared.php');

/**
 * The command rtorrent runs every garbage check. It is run here by sh, with
 * the escapes undone as rtorrent undoes them, and with a script in place of
 * the collector that records its arguments.
 */
class CollectorCommandTest extends TestCase
{
    private $dir;
    private $lists;
    private $ran;

    public function setUp()
    {
        $this->dir = sys_get_temp_dir() . '/erasedata command ' . getmypid();
        $this->lists = $this->dir . "/it's a, b; {c} lists";
        $this->ran = $this->dir . '/ran';
        mkdir($this->lists, 0777, true);
        file_put_contents($this->dir . '/collector.sh', 'echo "$@" > "$(dirname "$0")/ran"');
    }

    public function tearDown()
    {
        array_map('unlink', array_merge(glob($this->lists . '/*'), glob($this->dir . '/*.*'), glob($this->ran)));
        rmdir($this->lists);
        rmdir($this->dir);
    }

    public function testNoListStartsNoCollector()
    {
        $this->assertEquals(false, $this->collectorRan(), 'an empty directory');
        touch($this->lists . '/scheduler.lock');
        touch($this->lists . '/AB.pending');
        touch($this->lists . '/AB.list2.12.3.tmp');
        $this->assertEquals(false, $this->collectorRan(), 'no file the collector reads');
    }

    public function testAListStartsTheCollector()
    {
        touch($this->lists . '/AB.list2');
        $this->assertEquals('some user', $this->collectorRan(), 'one list');
        touch($this->lists . '/CD.list2');
        unlink($this->ran);
        $this->assertEquals('some user', $this->collectorRan(), 'two lists');
    }

    public function testAListOfThePreviousFormatStartsTheCollector()
    {
        touch($this->lists . '/AB.list');
        touch($this->lists . '/CD.list');
        $this->assertEquals('some user', $this->collectorRan(), 'lists to set aside');
    }

    public function testNothingInTheCommandEndsItForRtorrent()
    {
        $command = erasedataCollectorCommand($this->lists, 'php', '/update.php', 'user');
        $this->assertEquals(0, preg_match('/[,;}]/', preg_replace('/\\\\./s', '', $command)), 'no bare separator');
    }

    private function collectorRan()
    {
        $command = erasedataCollectorCommand($this->lists, 'sh', $this->dir . '/collector.sh', 'some user');
        // rtorrent takes a backslash off and keeps the character after it
        $command = preg_replace('/\\\\(.)/s', '$1', $command);
        // wait: the collector is started in the background
        exec('sh -c ' . escapeshellarg($command . "\nwait") . ' 2>&1', $output);
        $this->assertEquals([], $output, 'the check prints nothing');
        return(is_file($this->ran) ? trim(file_get_contents($this->ran)) : false);
    }
}
