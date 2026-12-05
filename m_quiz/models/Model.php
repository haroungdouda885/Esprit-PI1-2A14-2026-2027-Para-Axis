<?php

/**
 * Base Entity class.
 * Models represent pure data entities (private attributes, getters/setters, fromArray).
 * No SQL queries and no session storage belong here.
 */
abstract class Model
{
    abstract public function toArray();
}
