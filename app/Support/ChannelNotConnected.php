<?php

namespace App\Support;

use RuntimeException;

/** A reply was asked for on a channel the site cannot send on yet. Nothing was sent. */
class ChannelNotConnected extends RuntimeException {}
