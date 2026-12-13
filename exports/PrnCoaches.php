<?php
/**
 * PDF des arbitres et des entraîneurs de la compétition, avec le nom de leur structure.
 *
 * Présentation reprise du PDF du staff d'I@nseo (Tournament/PrnStaffField.php, non modifié),
 * qui affiche le code de la structure ; celui-ci en affiche le nom.
 *  - arbitres : staff de la page Staff d'I@nseo de type arbitre ou directeur des tirs,
 *    les mêmes que sur les lignes RARBITRES et ARBITRES du fichier TXT (voir index.php) ;
 *    leur « Local Bib » (code local), s'il est rempli, suit le nom : NOM Prénom || LocalBib (Structure) ;
 *  - entraîneurs : encart « Entraîneurs » de la page d'export (voir lib-coaches.php).
 */
require_once(dirname(__FILE__, 5) . '/config.php');
CheckTourSession(true);
checkFullACL(AclCompetition, 'cExport', AclReadOnly);
require_once('Common/pdf/ResultPDF.inc.php');
require_once(__DIR__ . '/lib-coaches.php');

// [fonction, NOM Prénom (et Local Bib), structure], dans l'ordre d'impression
$Lines=[];
$q=safe_r_sql("SELECT TiName, TiGivenName, TiCodeLocal, ItDescription, CoName
	FROM TournamentInvolved
	INNER JOIN InvolvedType ON ItId=TiType
	LEFT JOIN Countries ON CoId=TiCountry AND CoTournament=TiTournament
	WHERE TiTournament={$_SESSION['TourId']} AND (ItJudge>0 OR ItDoS>0)
	ORDER BY ItJudge=0, ItJudge, ItDoS=0, ItDoS, TiName, TiGivenName");
while($r=safe_fetch($q)) {
	$LocalBib=trim((string)$r->TiCodeLocal);
	$Lines[]=[
		get_text($r->ItDescription, 'Tournament', null, false, false, 'fr'),
		frCoachPdfName(['FamilyName' => $r->TiName, 'GivenName' => $r->TiGivenName]) . ($LocalBib!=='' ? ' || ' . $LocalBib : ''),
		trim((string)$r->CoName),
	];
}
foreach(getFrCoaches() as $Coach) {
	$Lines[]=['Entraîneurs', frCoachPdfName($Coach), $Coach['CoName']];
}

$pdf=new ResultPDF('Arbitres et entraîneurs', true, '', false);

if(!$Lines) {
	$pdf->Ln(10);
	$pdf->SetFont($pdf->FontStd, 'I', 10);
	$pdf->Cell(0, 6, 'Aucun arbitre ni entraîneur saisi.', 0, 1);
}

$OldFunction=null;
foreach($Lines as list($Function, $Name, $Structure)) {
	$Label='';
	if($Function!==$OldFunction) {
		// nouvelle fonction : on saute une ligne et on écrit son nom, comme le PDF du staff
		$pdf->Ln(10);
		$Label=$Function.' :';
		$OldFunction=$Function;
	}
	$pdf->SetFont($pdf->FontStd, 'B', 10);
	// 65 mm au lieu des 45 du PDF du staff : « Assistant du Directeur des tirs : » doit tenir
	$pdf->Cell(65, 6, $Label);
	$pdf->SetFont($pdf->FontStd, '', 10);
	$pdf->Cell(0, 6, $Name . ($Structure!=='' ? ' (' . $Structure . ')' : ''), 0, 1);
}

$pdf->Output();
