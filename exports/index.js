/*
 * Encart « Entraîneurs » de la page d'export FFTA.
 * Les numéros de licence saisis ici vont sur la ligne ENTRAINEURS du fichier TXT.
 * Côté serveur : index-action.php (adresse dans CoachAction, définie par index.php).
 */

var CoachDialog=null;

/** Envoie une modification de la liste, puis réaffiche la liste renvoyée par le serveur. */
function coachSend(act, data) {
	data.act=act;
	$.post(CoachAction, data, null, 'json')
		.done(function(res) {
			if(res.table!==undefined) {
				$('#CoachList').html(res.table);
			}
			if(res.error) {
				alert(res.msg);
			} else if(act=='add') {
				coachReset();
			}
		})
		.fail(function() {
			alert('Le serveur ne répond pas : la liste des entraîneurs n\'a pas été enregistrée.');
		});
}

function coachAdd() {
	coachSend('add', {
		Code: $('#CoachNewCode').val(),
		FamilyName: $('#CoachNewFamilyName').val(),
		GivenName: $('#CoachNewGivenName').val(),
		CoCode: $('#CoachNewCoCode').val(),
		CoName: $('#CoachNewCoName').val(),
	});
}

function coachEdit(obj) {
	var row=$(obj).closest('tr');
	coachSend('edit', {
		ref: row.attr('data-ref'),
		Code: row.find('[name="Code"]').val(),
		FamilyName: row.find('[name="FamilyName"]').val(),
		GivenName: row.find('[name="GivenName"]').val(),
		CoCode: row.find('[name="CoCode"]').val(),
		CoName: row.find('[name="CoName"]').val(),
	});
}

function coachDelete(obj) {
	var row=$(obj).closest('tr');
	var name=$.trim(row.find('[name="GivenName"]').val()+' '+row.find('[name="FamilyName"]').val());
	if(confirm('Retirer '+name+' de la liste des entraîneurs ?')) {
		coachSend('delete', {ref: row.attr('data-ref')});
	}
}

function coachReset() {
	$('#CoachNew input').val('');
	$('#CoachHint').text('');
}

/** Remplit la ligne de saisie avec une personne trouvée. */
function coachFill(person) {
	$('#CoachNewCode').val(person.Code);
	$('#CoachNewFamilyName').val(person.FamilyName);
	$('#CoachNewGivenName').val(person.GivenName);
	$('#CoachNewCoCode').val(person.CoCode);
	$('#CoachNewCoName').val(person.CoName);
	$('#CoachHint').text('');
}

/** Numéro de licence saisi : on complète nom, prénom et club depuis la base des licences. */
function coachFind(obj) {
	var code=$.trim(obj.value);
	$('#CoachHint').text('');
	if(code=='') {
		return;
	}
	$.getJSON(CoachAction, {act: 'find', Code: code}, function(res) {
		if(res.error) {
			alert(res.msg);
		} else if(res.rows.length) {
			coachFill(res.rows[0]);
		} else {
			$('#CoachHint').text('Licence '+code+' introuvable dans la base des licences : saisissez le nom et le prénom à la main.');
		}
	});
}

/** Fenêtre de recherche dans la base des licences (comme sur la page du staff). */
function coachSearch() {
	var code=$.trim($('#CoachNewCode').val());
	var name=$.trim($('#CoachNewFamilyName').val());
	CoachDialog=$.dialog({
		title: 'Rechercher un entraîneur',
		boxWidth: '75%',
		useBootstrap: false,
		backgroundDismiss: true,
		content: '<table class="Tabella">'
			+'<tr><th>Licence</th><th>Nom</th><th>Prénom</th><th>N° club</th><th>Club</th><th>Date de naissance</th></tr>'
			+'<tr id="CoachSearchForm">'
			+'<td class="Center"><input type="text" style="width:95%" name="Code"></td>'
			+'<td class="Center"><input type="text" style="width:95%" name="FamilyName"></td>'
			+'<td class="Center"><input type="text" style="width:95%" name="GivenName"></td>'
			+'<td class="Center" colspan="2"><input type="text" style="width:95%" name="Club" placeholder="n° ou nom du club"></td>'
			+'<td class="Center"><div class="Button" onclick="coachDoSearch()">Rechercher</div></td>'
			+'</tr>'
			+'<tbody id="CoachSearchResults"></tbody>'
			+'</table>',
		onContentReady: function() {
			var form=this.$content.find('#CoachSearchForm');
			form.find('[name="Code"]').val(code);
			form.find('[name="FamilyName"]').val(name);
			form.find('input').on('keydown', function(e) {
				if(e.key=='Enter') {
					coachDoSearch();
				}
			});
			if(code || name) {
				coachDoSearch();
			} else {
				form.find('[name="FamilyName"]').focus();
			}
		},
	});
}

function coachDoSearch() {
	var data={act: 'search'};
	var empty=true;
	$('#CoachSearchForm input').each(function() {
		data[this.name]=$.trim(this.value);
		if(data[this.name]!='') {
			empty=false;
		}
	});
	var body=$('#CoachSearchResults');
	if(empty) {
		body.html('<tr><td colspan="6" class="Center">Saisissez une licence, un nom, un prénom ou un club.</td></tr>');
		return;
	}
	$.getJSON(CoachAction, data, function(res) {
		body.empty();
		if(res.error) {
			alert(res.msg);
			return;
		}
		if(!res.rows.length) {
			body.html('<tr><td colspan="6" class="Center">Aucun licencié trouvé.</td></tr>');
			return;
		}
		$.each(res.rows, function(i, person) {
			$('<tr class="rowHover" style="cursor:pointer" title="Choisir">')
				.append(
					$('<td class="Center">').text(person.Code),
					$('<td>').text(person.FamilyName),
					$('<td>').text(person.GivenName),
					$('<td class="Center">').text(person.CoCode),
					$('<td>').text(person.CoName),
					$('<td class="Center">').text(person.DOB)
				)
				.on('click', function() {
					coachFill(person);
					CoachDialog.close();
				})
				.appendTo(body);
		});
		if(res.more) {
			body.append('<tr><td colspan="6" class="Center"><i>Seuls les premiers résultats sont affichés : précisez la recherche.</i></td></tr>');
		}
	});
}
