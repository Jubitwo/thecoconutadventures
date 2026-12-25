<div class="wrap head"><h1>Beiträge</h1><p class="lead">Geschichten, Tipps und alles, was keine einzelne Tour ist.</p></div>
<div class="wrap"><?= $list ? cards_html($list) . pager($pageNo, $pages) : '<div class="empty"><h2>Noch keine Beiträge</h2><p>Mitglieder können hier Geschichten und Tipps veröffentlichen.</p></div>' ?></div>
