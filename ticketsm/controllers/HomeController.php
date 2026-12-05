<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Article.php';

/**
 * Home page of the front office (shared): hero + most read health advice articles.
 */
class HomeController extends Controller
{
    protected $page   = 'home';
    protected $title  = "Par'Axis | Your everyday wellness store";
    protected $layout = 'FrontOffice';

    public function index()
    {
        $rows = $this->db->query(
            'SELECT * FROM articles WHERE published = 1 ORDER BY views DESC, id DESC LIMIT 3'
        )->fetchAll();
        $mostRead = array_map(fn($r) => Article::fromArray($r)->toArray(), $rows);

        $this->render('FrontOffice/home', [
            'mostRead' => $mostRead,
        ]);
    }
}
