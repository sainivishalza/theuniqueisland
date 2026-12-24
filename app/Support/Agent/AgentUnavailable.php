<?php

namespace App\Support\Agent;

use RuntimeException;

/** No AI connection is set up, or the AI service did not give a usable answer. The message is then left for a person. */
class AgentUnavailable extends RuntimeException {}
