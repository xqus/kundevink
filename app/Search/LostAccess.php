<?php

namespace App\Search;

use RuntimeException;

/** Google says no, and will keep doing so until the owner connects again. */
class LostAccess extends RuntimeException {}
