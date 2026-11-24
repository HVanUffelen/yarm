;(function ($) {
    function viafSearchUrl(name) {
        return 'https://www.viaf.org/en/viaf/search?field=cql.any%20all&index=VIAF&searchTerms=' + encodeURIComponent(name);
    }
    function lookupError(data, fallback) {
        var response = data.responseJSON || {};
        if (response.code === 'viaf_deferred' || response.code === 'viaf_unavailable') {
            var retryAt = new Date(response.retry_at);
            if (!isNaN(retryAt.getTime()) && typeof response.error === 'string') {
                return response.error + ' Try again after ' + retryAt.toLocaleString(undefined, { timeZoneName: 'short' }) +
                    '. This manual lookup was not queued; click the VIAF button again after that time.';
            }
        }
        return typeof response.message === 'string' ? response.message :
            (typeof response.error === 'string' ? response.error : fallback);
    }
    var onready = function () {
        // Search VIAF ID
        $(document).on('click', '.search-VIAF, #search-VIAF', function (e) {
            e.preventDefault();
            var form = $(this).parents('form');
            var error = form.find('#viafSearchError');
            var errorMessage = form.find('#viafSearchErrorMessage');
            var result = form.find('#viafSearchResult');
            var resultMessage = form.find('#viafSearchResultMessage');
            var multipleResults = form.find('#viafSearchMultipleResults');
            var multipleResultsMessage = form.find('#viafSearchMultipleResultsMessage');
            var VIAF_id_input = form.find('#VIAF_id');
            var loader = form.find('#searchLoader');
            var formData = form.serializeArray();
            var surname = formData.find(d => d.name == "name").value.trim();
            var first_name = formData.find(d => d.name == "first_name").value.trim();

            error.prop('hidden', true);
            result.prop('hidden', true);
            multipleResults.prop('hidden', true);
            loader.prop('hidden', true);

            if (surname) {
                loader.prop('hidden', false);
                var searchName = surname + ', ' + first_name;
                $.ajax({
                    url: window.location.origin + '/viafAutoSuggest',
                    data: {Name: searchName},
                    dataType: "json",
                    type: 'GET',

                    success: function (data) {

                        loader.prop('hidden', true);

                        if (data.result) {
                            var personalData = data.result.filter(viaf_data => viaf_data.nametype === "personal");
                            var idsEqual = personalData.every(viaf_data => viaf_data.viafid === personalData[0].viafid);

                            if (personalData.length <= 0) {
                                error.prop('hidden', false);
                                errorMessage.html("No VIAF found with name: " + searchName + '.');
                            } else if (personalData.length === 1 || idsEqual) {
                                result.prop('hidden', false);
                                error.prop('hidden', true);
                                VIAF_id_input.val(personalData[0].viafid);
                                resultMessage.children('#viaf-name').html(personalData[0].displayForm);
                                //resultMessage.children('#viaf-search-link').prop('href', 'https://viaf.org/viaf/search?query=local.personalNames%20all%20"' + searchName + '"&sortKeys=holdingscount&recordSchema=BriefVIAF');
                                resultMessage.children('#viaf-search-link').prop('href', viafSearchUrl(searchName));
                            } else {
                                multipleResults.prop('hidden', false);
                                error.prop('hidden', true);
                                multipleResultsMessage.children('#results-amount').html(personalData.length === 10 ? '10+' : personalData.length);
                                multipleResultsMessage.children('#search-name').html(searchName);
                                //location 'https://viaf.org/viaf/search?query=local.viafID+%3D+%22113230702%22'
                                //multipleResultsMessage.children('#viaf-search-link').prop('href', 'https://viaf.org/viaf/search?query=local.personalNames%20all%20"' + searchName + '"&sortKeys=holdingscount&recordSchema=BriefVIAF');
                                multipleResultsMessage.children('#viaf-search-link').prop('href', viafSearchUrl(searchName));
                            }
                        } else {
                            error.prop('hidden', false);
                            errorMessage.html("No VIAF found with name: " + searchName + '.');
                        }
                    },
                    error: function (data) {

                        loader.prop('hidden', true);
                        error.prop('hidden', false);
                        errorMessage.text(lookupError(data, 'VIAF lookup failed. Please try again later.'));
                    }
                });
            } else {
                error.prop('hidden', false);
                errorMessage.html("Enter name (and first name for better results).");
            }
        });

        function look4OrcidId(link) {
            if (link.indexOf('http://orcid.org') != -1) {
                return (link.substring(17));
            } else if (link.indexOf('https://orcid.org') != -1) {
                return (link.substring(18));
            } else {
                return '';
            }
        }

        // Search VIAF data
        $(document).on('click', '.search-VIAF-data, #search-VIAF-data', function (e) {

            e.preventDefault();
            var form = $(this).parents('form');
            var success = form.find('#viafSearchDataSuccess');
            var error = form.find('#viafSearchDataError');
            var errorMessage = form.find('#viafSearchDataErrorMessage');
            var loader = form.find('#searchDataLoader');
            var alternative_names = form.find('#alternative_names');
            var xLink = form.find('#xLinks-select');
            var select = xLink[0];
            var gender = form.find('#gender');
            var WKP_id = form.find('#WIKIDATA_id');
            var ISNI_id = form.find('#ISNI_id');
            var GND_id = form.find('#GND_id');
            var ORCID_id = form.find('#ORCID_id');
            var nationality = form.find('#nationality')
            var birth_year = form.find('#birth_year');
            var death_year = form.find('#death_year');
            var formData = $(this).parents('form').serializeArray();
            var VIAF_id = formData.find(d => d.name == "VIAF_id").value.trim();
            var ORCIDid = formData.find(d => d.name == "ORCID_id").value.trim();

            error.prop('hidden', true);
            success.prop('hidden', true);
            if (VIAF_id) {
                loader.prop('hidden', false);
                $.ajax({
                    type: 'GET',
                    url: window.location.origin + '/viafGetDataWithId',
                    data: {Id: VIAF_id.trim()},
                    dataType: 'json',
                    success: function (data) {

                        loader.prop('hidden', true);
                        error.prop('hidden', true);
                        success.prop('hidden', false);

                        // Get all duplicate names
                        // Get all subfields
                        var subfields = [];

                        if (data.x400s) {

                            if (Array.isArray(data.x400s.x400)) {
                                subfields = data.x400s.x400.map(x => x.datafield.subfield);
                            } else {
                                subfields = data.x400s.x400.datafield.subfield;
                            }
                        }

                        // Get names from subfields
                        var names = []
                        if (subfields.length > 0) {
                            subfields.forEach(s => {
                                if (Array.isArray(s)) {
                                    var name = '';
                                    s.forEach(si => {
                                        name = name.concat(' ' + si.content);
                                    });
                                    // Remove trailing whitespace
                                    name = name.trim();

                                    //remove link pseudonym
                                    if (name.indexOf('pseu') !== -1) {
                                        name = name.substring(0, (name.indexOf("pseu")-1)) + ', Pseud. ';
                                    }
                                    names.push(name);
                                } else {
                                    names.push(s.content);
                                }
                            });
                        }

                        // Remove duplicate names
                        var uniqueNames = [];
                        if (names.length > 0) {
                            names.forEach(name => {
                                // Remove all non-ASCII characters
                                var nameNoSpecialChars = name.replace(/[^\x00-\x7F]/g, "");
                                if ($.inArray(nameNoSpecialChars, uniqueNames) === -1) uniqueNames.push(name);
                            });
                        }

                        // Get only worldcat xLink??
                        var xLinkValue = [];

                        if (data.xLinks) {
                            if (Array.isArray(data.xLinks.xLink)) {
                                data.xLinks.xLink.forEach(x => {

                                    if (typeof x === 'string') {
                                        xLinkValue.push(x);
                                        if (x.indexOf('orcid.org') !== -1 && ORCIDid == '') {
                                            ORCID_id.val(look4OrcidId(x))
                                        } else if (x.indexOf('orcid.org') == -1) {
                                            $.fn.addOption(x, select, xLink);
                                        }
                                    } else {
                                        xLinkValue.push(x.content);
                                        if (x.content.indexOf('orcid.org') !== -1 && ORCIDid == '') {
                                            ORCID_id.val(look4OrcidId(x.content))
                                        } else if (x.content.indexOf('orcid.org') == -1) {
                                            $.fn.addOption(x.content, select, xLink);
                                        }
                                    }
                                });
                            } else {
                                if (typeof data.xLinks.xLink === 'string') {
                                    xLink.val([data.xLinks.xLink]);
                                    if (data.xLinks.xLink.indexOf('orcid.org') !== -1 && ORCIDid == '') {
                                        ORCID_id.val(look4OrcidId(data.xLinks.xLink))
                                    } else if (data.xLinks.xLink.indexOf('orcid.org') == -1) {
                                        $.fn.addOption(data.xLinks.xLink, select, xLink);
                                    }
                                } else {
                                    xLink.val([data.xLinks.xLink.content]);
                                    if (data.xLinks.xLink.content.indexOf('orcid.org') !== -1 && ORCIDid == '') {
                                        ORCID_id.val(look4OrcidId(data.xLinks.xLink.content))
                                    } else if (data.xLinks.xLink.content.indexOf('orcid.org') == -1) {
                                        $.fn.addOption(data.xLinks.xLink.content, select, xLink);
                                    }
                                }
                            }
                        }

                        var button = form.find('#select-all');
                        if (button.hasClass('all')) {
                            button.removeClass('all').addClass('none').text('Select all');
                        } else {
                            button.removeClass('none').addClass('all').text('Unselect all');
                        }


                        if (data.sources) {

                            if (Array.isArray(data.sources.source)) {
                                if (data.sources.source.find(s => s.content.startsWith('ISNI'))) {
                                    ISNI_id.val(data.sources.source.find(s => s.content.startsWith('ISNI')).nsid);
                                }
                                if (data.sources.source.find(s => s.content.startsWith('DNB'))) {
                                    GND_id.val(data.sources.source.find(s => s.content.startsWith('DNB')).content.substring(4));
                                }
                                if (data.sources.source.find(s => s.content.startsWith('WKP'))) {
                                    WKP_id.val(data.sources.source.find(s => s.content.startsWith('WKP')).nsid);
                                }
                            } else {
                                if (data.sources.source.content.startsWith('ISNI')) {
                                    data.sources.source.content.startsWith('ISNI') ? ISNI_id.val(data.sources.source.content) : undefined;
                                }
                                if (data.sources.source.content.startsWith('DNB')) {
                                    data.sources.source.content.startsWith('DNB') ? GND_id.val(data.sources.source.content.substring(4)) : undefined;
                                }
                                if (data.sources.source.content.startsWith('WKP')) {
                                    data.sources.source.content.startsWith('WKP') ? WKP_id.val(data.sources.source.nsid) : undefined;
                                }
                            }
                        }


                        if (data.nationalityOfEntity) {
                            if (Array.isArray(data.nationalityOfEntity.data)) {
                                nationality.val(data.nationalityOfEntity.data[0].text);
                            } else {
                                nationality.val(data.nationalityOfEntity.data.text);
                            }
                        }

                        alternative_names.val(uniqueNames.join(';'));
                        gender.val(data.fixed ? data.fixed.gender : '');
                        birth_year.val(data.birthDate === '0' ? null : parseInt(data.birthDate));
                        death_year.val(data.deathDate === '0' ? null : parseInt(data.deathDate));
                    },
                    error: function (data) {
                        loader.prop('hidden', true);
                        error.prop('hidden', false);
                        errorMessage.text(lookupError(data, 'VIAF data lookup failed. The identifier may need review; please try again later.'));
                    }
                });
            } else {
                error.prop('hidden', false);
                errorMessage.html("Enter VIAF ID.");
            }
        });

        $(document).on('click', '.new-xLink, #new-xLink', function (e) {
            e.preventDefault();
            var form = $(this).parents('form');
            var formData = form.serializeArray();
            var val = formData.find(d => d.name == "xLink_new").value.trim();
            if (val != '') {
                var xLink_new_form = form.find('#xLink_new');
                var xLink = form.find('#xLinks-select');
                var select = xLink[0];

                $.fn.addOption(val, select, xLink);

                // Clear xLink
                xLink_new_form.val(null);
            }
        });

        $.fn.getOptions = function (select) {
            var options = [];
            for (i = 0; i < select.length; i++) {
                options.push(select.options[i].text);
            }
            return options;
        }

        $.fn.addOption = function (val, select, selectObject) {

            if (!$.fn.getOptions(select).find(o => o.toLowerCase() == val.toLowerCase())) {
                var selectedOptions = selectObject.val();
                selectedOptions.push(val);
                var opt = document.createElement('option');
                opt.text = val;
                opt.value = val;

                select.add(opt);
                selectObject.val(selectedOptions);
            } else {
                console.warn('Option "' + val.toLowerCase() + '" already exists!');
            }
            //create ORCID ID
            if (val.indexOf('https://orcid.org/') != -1) {
                //console.log(val)
            }
        }
    };
    $(document).ready(onready);
}(jQuery));
