<?php
// Original PDF statement of the problem, when it has one. Leaves $statementPdf set ("" when there is none)
// so the view can skip the empty HTML sections. Only web links reach the iframe.
$statementPdf = trim($problem["statement_pdf"] ?? "");
if (!preg_match('#^https?://#i', $statementPdf)) {
    $statementPdf = "";
}
if ($statementPdf !== ""):
    $statementPdfUrl = htmlspecialchars($statementPdf, ENT_QUOTES);
?>
    <div class="mb-4">
        <h2 class="text-xl font-bold tracking-tight text-black mb-1">
            Enunciado
            <a href="<?php echo $statementPdfUrl ?>" target="_blank" rel="noopener" class="ml-2 text-sm font-medium text-blue-600 hover:underline">Abrir PDF</a>
        </h2>
        <iframe src="<?php echo $statementPdfUrl ?>" title="Enunciado en PDF" class="w-full border bg-white" style="height: 80vh"></iframe>
    </div>
<?php endif; ?>
