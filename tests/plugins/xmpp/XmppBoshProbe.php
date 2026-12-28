<?php

// Records each BOSH request instead of posting it, and answers with an empty
// body that opens session s1.
class XmppBoshProbe extends XMPPHP_BOSH
{
    public $requests = [];

    public function __sendBody($body = null, $recv = true)
    {
        if (!$body) {
            $body = $this->__buildBody();
        }
        $wait = $body['wait'];
        $this->requests[] = [
            'server' => $this->http_server,
            'wait' => ($wait === null) ? null : (string) $wait,
        ];
        return "<body xmlns='http://jabber.org/protocol/httpbind' sid='s1'/>";
    }
}
