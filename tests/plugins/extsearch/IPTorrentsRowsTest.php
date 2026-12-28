<?php

/**
 * IPTorrents lists results in a table whose rows have 9 cells, or 10 when the
 * site adds a column, and the engine reads seeds and peers from the last
 * cells of either layout. A row with any other count -- a notice or a
 * separator spanning the table -- is not a result and is skipped, before its
 * missing cells are read.
 */

$iptBase = sys_get_temp_dir() . '/extsearch-iptorrents-rows-' . getmypid();
mkdir($iptBase . '/settings', 0700, true);
$_ENV['RU_PROFILE_PATH'] = $iptBase;
$_ENV['RU_LOG_FILE'] = $iptBase . '/application.log';

require_once(__DIR__ . '/../../php/TestCase.php');
require_once(__DIR__ . '/../../../plugins/extsearch/engines.php');
require_once(__DIR__ . '/../../../plugins/extsearch/engines/IPTorrents.php');

// Answers each search page from a script instead of the network; past the
// script, the site's own "nothing more" page.
class IPTorrentsScriptedEngine extends IPTorrentsEngine
{
    public $pages = [];

    public function makeClient($url)
    {
        throw new RuntimeException('the engine asked for a live client: ' . $url);
    }

    public function fetch($url, $encode = 1, $method = "GET", $content_type = "", $body = "")
    {
        $client = new stdClass();
        $client->status = 200;
        $client->results = $this->pages ? (string) array_shift($this->pages) : '<p>No Torrents Found!</p>';
        $client->headers = [];
        return $client;
    }
}

class IPTorrentsRowsTest extends TestCase
{
    private const HEADER = '<tr><th>Type</th><th>Name</th></tr>';
    private const NOTICE = '<tr><td colspan="1">Freeleech</td><td>until Sunday</td></tr>';

    public function testARowOfAnotherLengthIsSkipped()
    {
        $ret = $this->search(self::HEADER . self::NOTICE . $this->row(10, 7));

        $this->assertEquals(['https://iptorrents.com/download.php/7/a.torrent'], array_keys($ret), 'only the result row is read');
    }

    public function testNineAndTenCellRowsAreBothRead()
    {
        $ret = $this->search(self::HEADER . $this->row(9, 1) . $this->row(10, 2));

        $this->assertEquals(2, count($ret), 'both layouts are results');
        $this->assertEquals(5, $ret['https://iptorrents.com/download.php/1/a.torrent']['seeds'] ?? null, 'a 9-cell row has its seeds in cell 7');
        $this->assertEquals(5, $ret['https://iptorrents.com/download.php/2/a.torrent']['seeds'] ?? null, 'a 10-cell row has its seeds in cell 8');
    }

    // A result row of $cells cells for torrent $id, with 5 seeds and 3 peers
    // in the last cells.
    private function row($cells, $id)
    {
        $tds = [
            '<td><img alt="Movies" src="c.png"></td>',
            '<td><a href="/details.php?id=' . $id . '">A Movie</a> 1.5 hours ago</td>',
            '<td></td>',
            '<td><a href="/download.php/' . $id . '/a.torrent">get</a></td>',
            '<td></td>',
            '<td>1.2 GB</td>',
        ];
        while (count($tds) < $cells - 2) {
            $tds[] = '<td></td>';
        }
        $tds[] = '<td>5</td>';
        $tds[] = '<td>3</td>';
        return '<tr>' . implode('', $tds) . '</tr>';
    }

    private function search($rows)
    {
        $engine = new IPTorrentsScriptedEngine();
        $engine->pages = ['<html><body><table id="torrents">' . $rows . '</table></body></html>'];
        $ret = [];
        $engine->action('a%20movie', 'all', $ret, 100, false);
        return $ret;
    }
}
