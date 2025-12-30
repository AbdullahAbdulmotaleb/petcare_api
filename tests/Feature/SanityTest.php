<?php

it('works in the testing environment', function () {
    $this->assertTrue(app()->environment('testing'));
});