<?php
/**
 * Entraîneurs de la compétition, pour l'export FFTA.
 *
 * Leurs numéros de licence sont écrits sur la ligne ENTRAINEURS du fichier TXT
 * (voir index.php), et ils s'impriment avec les arbitres dans PrnCoaches.php.
 * La liste est rangée par compétition dans ModulesParameters (module FFTA,
 * paramètre Coaches), comme les autres réglages du Set FR : aucune table I@nseo
 * n'est créée ni modifiée.
 *
 * Un entraîneur : ['Code' => n° de licence, 'FamilyName' => nom, 'GivenName' => prénom,
 *                  'CoCode' => n° du club, 'CoName' => nom du club]
 */

/** Liste des entraîneurs de la compétition ouverte. */
function getFrCoaches() {
	$Fields=['Code' => '', 'FamilyName' => '', 'GivenName' => '', 'CoCode' => '', 'CoName' => ''];
	$List=getModuleParameter('FFTA', 'Coaches', [], 0, true);
	$Coaches=[];
	if(is_array($List)) {
		foreach($List as $Coach) {
			if(is_array($Coach)) {
				// seuls ces champs sont gardés (un ancien champ disparaît au prochain enregistrement)
				$Coaches[]=array_intersect_key($Coach, $Fields) + $Fields;
			}
		}
	}
	return $Coaches;
}

/** NOM Prénom, comme sur le PDF du staff d'I@nseo. */
function frCoachPdfName($Coach) {
	return trim(mb_strtoupper($Coach['FamilyName'], 'UTF-8').' '.$Coach['GivenName']);
}

/** Numéros de licence pour la ligne ENTRAINEURS du fichier TXT. */
function getFrCoachCodes() {
	$Codes=[];
	foreach(getFrCoaches() as $Coach) {
		if($Coach['Code']!=='') {
			$Codes[]=$Coach['Code'];
		}
	}
	return $Codes;
}

/** Enregistre la liste triée par nom ; une liste vide supprime le paramètre. */
function saveFrCoaches($List) {
	$List=array_values($List);
	usort($List, function($a, $b) {
		return strcasecmp($a['FamilyName'].' '.$a['GivenName'], $b['FamilyName'].' '.$b['GivenName']);
	});
	if($List) {
		setModuleParameter('FFTA', 'Coaches', $List);
	} else {
		delModuleParameter('FFTA', 'Coaches');
	}
}

/** N° de licence en majuscules, sans espaces. */
function cleanFrCoachCode($Code) {
	return strtoupper(preg_replace('/\s+/', '', (string)$Code));
}

/**
 * Nettoie et vérifie un entraîneur venu du formulaire.
 * Renvoie [entraîneur, message d'erreur] ; le message est vide si tout va bien.
 */
function cleanFrCoach($Src) {
	$Text=function($Value, $Max) {
		// les tabulations et retours à la ligne casseraient le fichier TXT
		$Value=preg_replace('/\s+/u', ' ', (string)$Value);
		return mb_substr(trim((string)$Value), 0, $Max);
	};
	$Coach=[
		'Code' => cleanFrCoachCode($Src['Code'] ?? ''),
		'FamilyName' => $Text($Src['FamilyName'] ?? '', 64),
		'GivenName' => $Text($Src['GivenName'] ?? '', 64),
		'CoCode' => $Text($Src['CoCode'] ?? '', 10),
		'CoName' => $Text($Src['CoName'] ?? '', 64),
	];
	if(!preg_match('/^[A-Z0-9]{1,9}$/', $Coach['Code'])) {
		return [$Coach, 'Le numéro de licence est obligatoire : lettres et chiffres seulement, 9 caractères au plus.'];
	}
	if($Coach['FamilyName']==='' or $Coach['GivenName']==='') {
		return [$Coach, 'Le nom et le prénom de l\'entraîneur sont obligatoires.'];
	}
	return [$Coach, ''];
}

/** Lignes HTML de la liste : champs modifiables si $CanEdit, texte seul sinon. */
function renderFrCoachRows($CanEdit) {
	$Coaches=getFrCoaches();
	if(!$Coaches) {
		return '<tr><td colspan="6" class="Center"><i>Aucun entraîneur saisi : la ligne ENTRAINEURS du fichier TXT restera vide.</i></td></tr>';
	}
	$Html='';
	foreach($Coaches as $Coach) {
		$h=array_map(function($Value) {
			return htmlspecialchars((string)$Value, ENT_QUOTES, 'UTF-8');
		}, $Coach);
		if($CanEdit) {
			$Html.='<tr data-ref="'.$h['Code'].'">'
				.'<td class="Center"><input type="text" size="10" maxlength="9" name="Code" value="'.$h['Code'].'" onchange="coachEdit(this)"></td>'
				.'<td class="Center"><input type="text" maxlength="64" name="FamilyName" value="'.$h['FamilyName'].'" onchange="coachEdit(this)"></td>'
				.'<td class="Center"><input type="text" maxlength="64" name="GivenName" value="'.$h['GivenName'].'" onchange="coachEdit(this)"></td>'
				.'<td class="Center"><input type="text" size="8" maxlength="10" name="CoCode" value="'.$h['CoCode'].'" onchange="coachEdit(this)"></td>'
				.'<td class="Center"><input type="text" maxlength="64" name="CoName" value="'.$h['CoName'].'" onchange="coachEdit(this)"></td>'
				.'<td class="Center"><input type="button" value="Supprimer" onclick="coachDelete(this)"></td>'
				.'</tr>';
		} else {
			$Html.='<tr>'
				.'<td class="Center">'.$h['Code'].'</td>'
				.'<td>'.$h['FamilyName'].'</td>'
				.'<td>'.$h['GivenName'].'</td>'
				.'<td class="Center">'.$h['CoCode'].'</td>'
				.'<td>'.$h['CoName'].'</td>'
				.'<td></td>'
				.'</tr>';
		}
	}
	return $Html;
}

/**
 * Cherche des personnes dans la base des licences (LookUpEntries, pays de la
 * compétition), puis parmi les archers inscrits. Lecture seule.
 * Critères : Code (n° de licence exact), FamilyName, GivenName, Club (n° ou nom).
 * Renvoie [personnes, true si la liste a été coupée à $Limit lignes].
 */
function findFrCoachPeople($Crit, $Limit=200) {
	$Lue=[];
	$Ent=[];
	$Code=cleanFrCoachCode($Crit['Code'] ?? '');
	if($Code!=='') {
		$Lue[]='LueCode='.StrSafe_DB($Code);
		$Ent[]='EnCode='.StrSafe_DB($Code);
	}
	foreach(['FamilyName' => ['LueFamilyName', 'EnFirstName'], 'GivenName' => ['LueName', 'EnName']] as $Key => $Fields) {
		$Value=trim((string)($Crit[$Key] ?? ''));
		if($Value!=='') {
			$Like="like '%".StrSafe_DB($Value, true)."%'";
			$Lue[]="{$Fields[0]} $Like";
			$Ent[]="{$Fields[1]} $Like";
		}
	}
	$Club=trim((string)($Crit['Club'] ?? ''));
	if($Club!=='') {
		$Like="like '%".StrSafe_DB($Club, true)."%'";
		$Lue[]="(LueCountry $Like or LueCoShort $Like or LueCoDescr $Like)";
		$Ent[]="(CoCode $Like or CoName $Like)";
	}
	if(!$Lue) {
		return [[], false];
	}

	$Limit=intval($Limit);
	$q=safe_r_sql("(select LueCode as Code, LueFamilyName as FamilyName, LueName as GivenName, LueCountry as CoCode, LueCoShort as CoName, if(LueCtrlCode=0, '', LueCtrlCode) as DOB, 1 as LUE
			from LookUpEntries
			inner join Tournament on ToId={$_SESSION['TourId']} and ToIocCode=LueIocCode
			where ".implode(' and ', $Lue).")
		union
		(select EnCode, EnFirstName, EnName, CoCode, CoName, if(EnDob=0, '', EnDob), 0
			from Entries
			inner join Countries on CoId=EnCountry and CoTournament=EnTournament
			where EnTournament={$_SESSION['TourId']} and ".implode(' and ', $Ent).")
		order by FamilyName, GivenName, Code
		limit $Limit");
	$Rows=[];
	$Count=0;
	while($r=safe_fetch($q)) {
		$Count++;
		$r->Code=cleanFrCoachCode($r->Code);
		// une licence a une ligne par arme dans la base : on garde la première,
		// en préférant la base des licences aux inscriptions de la compétition
		if(!isset($Rows[$r->Code]) or ($r->LUE and !$Rows[$r->Code]->LUE)) {
			$Rows[$r->Code]=$r;
		}
	}
	return [array_values($Rows), $Count>=$Limit];
}
