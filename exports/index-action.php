<?php
/**
 * Actions de l'encart « Entraîneurs » de la page d'export FFTA (voir lib-coaches.php).
 *   list               : lignes de la liste
 *   add, edit, delete  : modifient la liste (POST, droit d'écriture sur les données de la compétition)
 *   find               : n° de licence → nom, prénom et club (base des licences, puis archers inscrits)
 *   search             : recherche par licence, nom, prénom ou club
 */
$JSON=['error' => 1, 'msg' => 'Session expirée ou droits insuffisants : rechargez la page.'];
require_once(dirname(__FILE__, 5) . '/config.php');
require_once(__DIR__ . '/lib-coaches.php');

if(!CheckTourSession() or !hasFullACL(AclCompetition, 'cExport', AclReadOnly)) {
	JsonOut($JSON);
}
$CanEdit=hasFullACL(AclCompetition, 'cData', AclReadWrite);
$Act=($_REQUEST['act'] ?? 'list');

if($Act!=='list' and !$CanEdit) {
	$JSON['msg']='Vous n\'avez pas le droit de modifier la liste des entraîneurs.';
	JsonOut($JSON);
}
if(in_array($Act, ['add', 'edit', 'delete'], true) and $_SERVER['REQUEST_METHOD']!=='POST') {
	JsonOut($JSON);
}

$JSON['error']=0;
$JSON['msg']='';

switch($Act) {
	case 'add':
		list($Coach, $JSON['msg'])=cleanFrCoach($_POST);
		if(!$JSON['msg']) {
			$List=getFrCoaches();
			if(in_array($Coach['Code'], array_column($List, 'Code'), true)) {
				$JSON['msg']='La licence '.$Coach['Code'].' est déjà dans la liste des entraîneurs.';
			} else {
				$List[]=$Coach;
				saveFrCoaches($List);
			}
		}
		break;
	case 'edit':
		list($Coach, $JSON['msg'])=cleanFrCoach($_POST);
		if(!$JSON['msg']) {
			$Ref=cleanFrCoachCode($_POST['ref'] ?? '');
			$List=getFrCoaches();
			$Codes=array_column($List, 'Code');
			$Idx=array_search($Ref, $Codes, true);
			if($Idx===false) {
				$JSON['msg']='Cet entraîneur n\'est plus dans la liste : elle a peut-être été modifiée depuis un autre poste.';
			} elseif($Coach['Code']!==$Ref and in_array($Coach['Code'], $Codes, true)) {
				$JSON['msg']='La licence '.$Coach['Code'].' est déjà dans la liste des entraîneurs.';
			} else {
				$List[$Idx]=$Coach;
				saveFrCoaches($List);
			}
		}
		break;
	case 'delete':
		$Ref=cleanFrCoachCode($_POST['ref'] ?? '');
		saveFrCoaches(array_filter(getFrCoaches(), function($Coach) use ($Ref) {
			return $Coach['Code']!==$Ref;
		}));
		break;
	case 'find':
		list($JSON['rows'], $JSON['more'])=findFrCoachPeople(['Code' => ($_REQUEST['Code'] ?? '')]);
		JsonOut($JSON);
	case 'search':
		list($JSON['rows'], $JSON['more'])=findFrCoachPeople($_REQUEST);
		JsonOut($JSON);
	case 'list':
		break;
	default:
		$JSON['msg']='Action inconnue.';
}

if($JSON['msg']) {
	$JSON['error']=1;
}
$JSON['table']=renderFrCoachRows($CanEdit);
JsonOut($JSON);
