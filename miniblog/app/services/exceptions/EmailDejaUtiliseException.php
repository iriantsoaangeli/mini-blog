<?php

namespace app\services\exceptions;

use Exception;

/** La nouvelle adresse a été prise par un autre compte entre la demande et le clic sur le lien */
class EmailDejaUtiliseException extends Exception
{
}
