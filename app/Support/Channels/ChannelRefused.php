<?php

namespace App\Support\Channels;

use RuntimeException;

/** A channel would not take a reply (outside its reply window, or the platform refused it). The message says why, for the admin. */
class ChannelRefused extends RuntimeException {}
