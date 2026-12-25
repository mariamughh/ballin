<?php
// Insurance functions (Person 4).

/**
 * Records the insurance taken from one earning.
 *
 * EMPTY VERSION: it does nothing yet, so Person 2 can already call it from
 * split_earning(). The real version will insert one row in insurance_payments
 * with today's date. It will not change any box balance, because the split
 * already adds the insurance part to the insurance box.
 *
 * $amount is the insurance share, not the full earning.
 * Example: for an earning of 1,000 EGP at 10%, pass 100.
 */
function record_insurance_payment($worker_id, $earning_id, $amount)
{
    // TODO: insert the row once includes/db.php and database/schema.sql exist.
}
