<?php
namespace RPBL {
    function e() { echo 'e'; }
}
namespace {
    function e() { \RPBL\e(); }
}
// Simulate users.php
namespace {
    use function RPBL\e;
    e();
}
