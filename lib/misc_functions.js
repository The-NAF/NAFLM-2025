/*
 *  Copyright (c) Nicholas Mossor Rathmann <nicholas.rathmann@gmail.com> 2008-2009. All Rights Reserved.
 *
 *
 *  This file is part of NAFLM.
 *
 *  NAFLM is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  NAFLM is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */
 
var MERC_CNT = 1; // Used by add/rmstarmerc() routines.
 
/*************************
 *  General functions.
 *************************/
 
function IsNumeric(sText, allowNegative)
{
    var ValidChars = "0123456789" + (allowNegative ? "-" : "");
    var IsNumber = true;
    var Char;
    
    for (i = 0; i < sText.length && IsNumber == true; i++) { 
        Char = sText.charAt(i); 
        if (ValidChars.indexOf(Char) == -1) {
            IsNumber = false;
        }
    }
    return IsNumber;
}

function numErrorAllowNegative(field) {
    numError(field, true);
}

function numError(field, allowNegative)
{
    /* Tests for invalid (non-numeric) input in player attribute field, and resets field if so. */
    if (!IsNumeric(field.value, allowNegative)) {
        alert("Sorry. Only numeric values are allowed in the field you changed. Try again.");
        field.value = "0";
    }
    if (field.value.length == 0) {
        field.value = "0";
    }
}

function scrollTop()
{
      window.scrollTo(0, 0);
}

function scrollBottom()
{
    if (document.body.scrollHeight) { 
      window.scrollTo(0, document.body.scrollHeight); 
    } 
    else if (screen.height) { // IE5 
      window.scrollTo(0, screen.height);
    }
}

/*************************
 *  These functions are used in the match report section.
 *************************/

function addHatredKeywordsToOpponent(opponentTeamId, keywordIds)
{
    /*
        Adds any of keywordIds (a star's phpStars[...]['keyword'] array, which mixes positional and non-positional
        ids) that are actual Hatred keywords (present in phpHatNames) as an <option> to every Hatred ("hat_...")
        select belonging to opponentTeamId's own player rows — the tables server-rendered with data-team="<id>" in
        class_match_htmlout.php's report(). Silently skips ids already offered there (eg. already on the roster, or
        already added by an earlier star), so re-running this never creates duplicate options.
    */
    if (!keywordIds) { return; }
    var tables = document.querySelectorAll('table[data-team="' + opponentTeamId + '"]');
    for (var ki in keywordIds) {
        var kwId = keywordIds[ki];
        if (!(kwId in phpHatNames)) { continue; } // A positional keyword (or unknown id): not a Hatred option.
        for (var ti = 0; ti < tables.length; ti++) {
            var hatSelects = tables[ti].querySelectorAll("select[name^='hat_']");
            for (var hi = 0; hi < hatSelects.length; hi++) {
                var sel = hatSelects[hi];
                var already = false;
                for (var oi = 0; oi < sel.options.length; oi++) {
                    if (sel.options[oi].value == kwId) {
                        already = true;
                        // Was only offered under "Self Injured" (own team's keyword): now the opponent has it too, so move it
                        // up into the main list, matching how the server renders it after a save.
                        var opt = sel.options[oi], grp = opt.parentNode;
                        if (grp.tagName == 'OPTGROUP') {
                            sel.insertBefore(opt, grp);
                            if (grp.children.length == 0) { sel.removeChild(grp); }
                        }
                        break;
                    }
                }
                if (!already) {
                    var grp2 = sel.querySelector('optgroup');
                    sel.insertBefore(new Option(phpHatNames[kwId], kwId), grp2); // above "Self Injured" (appends if none)
                }
            }
        }
    }
}

function addHatredKeywordsToSelf(teamId, keywordIds)
{
    /*
        A Star hired by teamId can also injure its own team-mates (eg. Throw Team-mate), so its Hatred keywords are offered
        to teamId's own Hatred selects under the "Self Injured" group (label from the select's data-self-label). Skips ids
        the select already offers anywhere, so nothing is ever listed twice.
    */
    if (!keywordIds) { return; }
    var tables = document.querySelectorAll('table[data-team="' + teamId + '"]');
    for (var ki in keywordIds) {
        var kwId = keywordIds[ki];
        if (!(kwId in phpHatNames)) { continue; }
        for (var ti = 0; ti < tables.length; ti++) {
            var hatSelects = tables[ti].querySelectorAll("select[name^='hat_']");
            for (var hi = 0; hi < hatSelects.length; hi++) {
                var sel = hatSelects[hi];
                var already = false;
                for (var oi = 0; oi < sel.options.length; oi++) {
                    if (sel.options[oi].value == kwId) { already = true; break; }
                }
                if (already) { continue; }
                var grp = sel.querySelector('optgroup');
                if (!grp) {
                    grp = document.createElement('optgroup');
                    grp.label = sel.getAttribute('data-self-label') || 'Self Injured';
                    sel.appendChild(grp);
                }
                grp.appendChild(new Option(phpHatNames[kwId], kwId));
            }
        }
    }
}

function addStarMerc(table_id, id)
{
    /* 
        Adds a star or merc entry to a team's match report depending on table_id value (== 1 or 2).
    */
    
    var table  = document.getElementById('starsmercs_'+table_id);
    var rows   = table.rows.length;
    var fields = ['Name', 'Hiring cost', 'Additional skills', 'MVP', 'Cp', 'TD', 'Int', 'BH', 'SI', 'Ki', 'Misc SPP', 'Remove'];

    /* Header. */
    if (rows == 0) {
        table.insertRow(0);
        for (i = 0; i < fields.length; i++) {
            var td   = document.createElement('td');
            var font = document.createElement('font'); 
            var txt  = document.createTextNode(fields[i]);
            font.style.fontStyle = 'italic';
            font.appendChild(txt);
            td.appendChild(font); 
            table.rows[0].appendChild(td);
        }
        rows++;
    }

    /* Player entry. */
    var x = new Array();

    // Merc?
    if (id == ID_MERCS) {
        idm = '_'+ID_MERCS+'_'+MERC_CNT;
        x[0] = 'Mercenary' + '<input type="hidden" id="team'+idm+'" name="team'+idm+'" value="'+table_id+'">';
        x[1] = 'depends on position';
        x[2] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="skills'+idm+'" name="skills'+idm+'">';
        x[3] = '<INPUT TYPE="CHECKBOX" id="mvp'+idm+'" NAME="mvp'+idm+'" value="1">';
        x[4] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="cp'+idm+'" name="cp'+idm+'">';
        x[5] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="td'+idm+'" name="td'+idm+'">';
        x[6] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="intcpt'+idm+'" name="intcpt'+idm+'">';
        x[7] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="bh'+idm+'" name="bh'+idm+'">';
        x[8] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="si'+idm+'" name="si'+idm+'">';
        x[9] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="ki'+idm+'" name="ki'+idm+'">';
        x[10] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" value="0" id="misc'+idm+'" name="misc'+idm+'">';
        x[11] = '<a href="javascript:void(0)" onclick="rmStarMerc('+ID_MERCS+','+MERC_CNT+');">Remove</a>';
        MERC_CNT++;
    }
    // Star?
    else {
        var table_id2 = (table_id == 1) ? 2 : 1;
        var stars     = document.getElementById('stars_'+table_id);
        var stars2    = document.getElementById('stars_'+table_id2); // The other stars table.
        var pos       = null;

        for (s in phpStars) {
            if (phpStars[s]['id'] == id) {
                pos = s;
            }
        }

        // Let the OPPOSING team's Hatred dropdowns pick up this star's keyword(s) immediately, without needing the
        // report saved and reloaded first.
        addHatredKeywordsToOpponent(table_id2, phpStars[pos]['keyword']);
        // ...and the hiring team's own "Self Injured" group (a Star can injure its own team-mates too).
        addHatredKeywordsToSelf(table_id, phpStars[pos]['keyword']);

        x[0] = pos + '<input type="hidden" id="team_'+id+'" name="team_'+id+'" value="'+table_id+'">';
        x[1] = phpStars[pos]['cost']/1000+'k';
        x[2] = 'N/A';
        x[3] = '<INPUT TYPE="CHECKBOX" id="mvp_'+id+'" NAME="mvp_'+id+'" value="1">';
        x[4] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="cp_'+id+'" name="cp_'+id+'" value="0">';
        x[5] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="td_'+id+'" name="td_'+id+'" value="0">';
        x[6] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="intcpt_'+id+'" name="intcpt_'+id+'" value="0">';
        x[7] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="bh_'+id+'" name="bh_'+id+'" value="0">';
        x[8] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="si_'+id+'" name="si_'+id+'" value="0">';
        x[9] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="ki_'+id+'" name="ki_'+id+'" value="0">';
        x[10] = '<input type="text" onChange="numError(this);" size="1" maxlength="2" id="misc_'+id+'" name="misc_'+id+'" value="0">';
        x[11] = '<a href="javascript:void(0)" onclick="rmStarMerc('+id+',0);">Remove</a>';
            
        // Remove star from add-list drop-downs.
        for (i = 0; i < stars.options.length; i++) {
            if (stars.options[i].value == id) {
                stars.remove(i);
                break;
            }
        }
        for (i = 0; i < stars2.options.length; i++) {
            if (stars2.options[i].value == id) {
                stars2.remove(i);
                break;
            }
        }
        if (stars.length == 0) { // could also be stars2.
            document.getElementById('addStarsBtn_'+table_id).disabled = true;
            stars.disabled = true;
            document.getElementById('addStarsBtn_'+table_id2).disabled = true;
            stars2.disabled = true;
        }
    }
    
    // Add the table row.
    table.insertRow(rows);
    
    for (i = 0; i < x.length; i++) { 
        table.rows[rows].appendChild(document.createElement('td'));
        table.rows[rows].cells[i].innerHTML = x[i];
    }
    
    return (id == ID_MERCS) ? MERC_CNT-1 : 0;
}

function rmStarMerc(id, nr)
{
    /* 
        Remove a star or merc entry from a team's match report. 
    */
    
    // NOTE: the "nr" argument is only used when mercs are to be removed.
    
    var str = 'team_'+id + ((id == ID_MERCS) ? '_'+nr : '');
    var ref = document.getElementById(str);
    
    // Look through each table for the star/merc and remove it.
    for (i = 1; i <= 2; i++) {
        var t = document.getElementById('starsmercs_'+i);
        for (j = 0; j < t.rows.length; j++) { 
            if (ref.parentNode == t.rows[j].cells[0]) {
                t.deleteRow(j);
                break;
            }
        }
    }
    
    /* Add star to drop-down menu again. */
        
    if (id != ID_MERCS) {
    
        var s1  = document.getElementById('stars_1');
        var s2  = document.getElementById('stars_2');
        var pos = ''; // Value of position field.

        for (s in phpStars) {
            if (phpStars[s]['id'] == id) {
                pos = s;
                break;
            }
        }

        // When re-adding stars to drop-down there will always be 1 or more stars in drop-down. Therefore we always re-enable the menu and button.
        document.getElementById('addStarsBtn_1').disabled = false;
        document.getElementById('addStarsBtn_2').disabled = false;
        s1.disabled = false;
        s2.disabled = false;
        
        try {
            s1.add(new Option(pos, id), null);
            s2.add(new Option(pos, id), null);
        }
        catch (e) { // IE
            s1.add(new Option(pos, id), 0);
            s2.add(new Option(pos, id), 0);
        }
    }
}

function existingStarMerc(table_id, id, mdat)
{
    /*
        Like addStarMerc(), but fills the added entry with field values from "mdat".
    */
    
    var nr    = addStarMerc(table_id, id);
    var table = document.getElementById('starsmercs_'+table_id);

    if (id == ID_MERCS) {
        id = id+'_'+nr;
    }

    for (d in mdat) {
        e = document.getElementById(d+'_'+id);
        if (d == 'mvp') {
            e.checked = (mdat[d]) ? true : false;
        }
        else {
            e.value = mdat[d];
        }
    }    
}

/*************************
 *  Jquery shortcuts
 *************************/
 
function fadeIn(id)         { return $('#'+id).fadeIn('slow');}
function fadeOut(id)        { return $('#'+id).fadeOut('slow');}
function slideDown(id)      { return $('#'+id).slideDown('slow');}
function slideDownFast(id)  { return $('#'+id).slideDown('fast');}
function slideUp(id)        { return $('#'+id).slideUp('slow');}
function slideUpFast(id)    { return $('#'+id).slideUp('fast');}
function slideToggle(id)    { return $('#'+id).slideToggle("slow");}
function slideToggleFast(id){ return $('#'+id).slideToggle("fast");}
function toggle(id)         { return $('#'+id).toggle("slow");}
