<?php

namespace App\Domain\Talent\Exceptions;

use RuntimeException;

/**
 * Undangan tidak dapat dikirim atau diterima. Pesannya aman ditampilkan ke pengguna.
 */
class TalentInvitationException extends RuntimeException {}
