const wdk = WBK({
    instance: "https://www.wikidata.org",
    sparqlEndpoint:"https://query.wikidata.org/sparql"
});

;(function ($) {
    function safeAuthorityUrl(value) {
        if (typeof value !== 'string' || !/^https?:\/\//i.test(value) || /[\u0000-\u0020\u007f\\]/.test(value)) return null;
        try {
            const url = new URL(value);
            return url.username || url.password ? null : url.href;
        } catch (error) {
            return null;
        }
    }

    var onready = function () {
        $(document).on('click', '.editName', function (e) {
            e.preventDefault();
            var data_name = JSON.parse($(this).attr('data-name'));
            var form = $('#modal').parents('form');
            var xLink = form.find('#xLinks-select');
            var select = xLink[0];
            xLink.find('option').remove();

            for (var attr in data_name) {
                form.find('#' + (attr==="xLink[]"?"xLink-select":attr)).val(data_name[attr]);
            }
            if (data_name['xLink'] != undefined) {
                data_name['xLink'].split(';').forEach(x => {
                    $.fn.addOption(x, select, xLink);
                });
            }
            $('#modal').modal('show');
            $('#modal').find('#viafSearchError').prop('hidden', true);
            $('#modal').find('#viafSearchResult').prop('hidden', true);
            $('#modal').find('#viafSearchMultipleResults').prop('hidden', true);
            $('#modal').find('#viafSearchDataSuccess').prop('hidden', true);
            $('#modal').find('#viafSearchDataError').prop('hidden', true);
            $('#modal').find('#wikiSearchError').prop('hidden', true);
            $('#modal').find('#wikiSearchResult').prop('hidden', true);
            $('#modal').find('#wikiSearchDataSuccess').prop('hidden', true);
            $('#modal').find('#wikiSearchDataError').prop('hidden', true);
            $('#modal').find('#wikiViafWarning').prop('hidden', true);
        });

        $(document).on('click', '#btn-person-update', function (e) {
            e.preventDefault();
            var form = $('#newPersonForm');
            form.validate();
            if (form.valid()) {
                $('#modal').modal('hide');
                var formData = form.serializeArray();
                var id = formData.find(fd => fd.name == 'id').value.trim();
                var card = $(document).find('#card' + id);
                var xLinks = card.find('#xLinks');
                xLinks.children().remove();
                var xLinkValue = '';
                var alerts = card.find(".alert");
                console.log(alerts);

                formData.forEach(fd => {
                    var htmlElement = card.find('.' + (fd.name==="xLink[]"?"xLink":fd.name)).not('input');
                    var inputElement = card.find('input' + (fd.name==="xLink[]"?" #xLinks-select":"."+fd.name));
                    if (fd.value != '' && fd.value != undefined && fd.value != []) {
                        if (htmlElement.hasClass('font-italic small text-secondary')) {
                            htmlElement.removeClass('font-italic small text-secondary')
                        }
                        if (inputElement.val() != fd.value && fd.name != 'xLink[]') {
                            htmlElement.addClass('text-info');
                        }
                        if (fd.name == 'gender') {
                            inputElement.val(fd.value);
                            switch (fd.value) {
                                case 'a':
                                    htmlElement.html('Female');
                                    break;
                                case 'b':
                                    htmlElement.html('Male');
                                    break;
                                case 'c':
                                    htmlElement.html('Other');
                                    break;
                                case 'u':
                                    htmlElement.html('Unknown');
                                    break;
                            }
                        } else if (fd.name == 'WIKIDATA_image') {
                            const imageUrl = safeAuthorityUrl(fd.value);
                            if (imageUrl) {
                                const imageLink = $('<a>').attr({href: imageUrl, target: '_blank', rel: 'noopener noreferrer'})
                                    .addClass('ml-2 WIKIDATA_image')
                                    .append($('<img>').attr({src: imageUrl, height: 100}).addClass('modal-new-img'));
                                htmlElement.replaceWith(imageLink);
                            } else {
                                htmlElement.replaceWith($('<span>').addClass('WIKIDATA_image').text(fd.value));
                            }
                            inputElement.val(fd.value);

                            changeAlerts(alerts,card);

                        } else if (fd.name == 'xLink[]') {
                            xLinks.prop('hidden', false);
                            xLinks.siblings('.xLink').prop('hidden', true);
                            xLinkValue = xLinkValue.concat(fd.value + ';');
                            const linkUrl = safeAuthorityUrl(fd.value);
                            const newXLink = $('<li>').addClass('xLink');
                            if (linkUrl) {
                                newXLink.append($('<a>').attr({href: linkUrl, target: '_blank', rel: 'noopener noreferrer'}).text(fd.value));
                            } else {
                                newXLink.text(fd.value);
                            }
                            xLinks.append(newXLink);

                            changeAlerts(alerts,card);

                        } else {
                            htmlElement.text(fd.value);
                            inputElement.val(fd.value);
                        }
                    } else {
                        var unknown = $('<span>').addClass('font-italic small text-secondary').addClass(fd.name).text('No data found');
                        htmlElement.replaceWith(unknown);
                        inputElement.val(fd.value);
                    }
                });
                card.find('input.xLink').val(xLinkValue);
                card.find('input.checked').val('true');
                card.find('input.auto_success').val(null);
                card.find('.editName').attr('data-name', formDataToJSON(formData));
                card.find('.confirmOne').attr('data-name', formDataToJSON(formData));
            }
        });

        function changeAlerts(alerts, card){
            if (!alerts.hasClass('alert-success')) {
                alerts.hide();
                alerts.filter('.manual-change').show();
                card.find('.btn.view').removeClass('alert-danger').removeClass('border-danger').addClass('alert-warning').addClass('border-warning');
            }

        }

        function formDataToJSON(formData) {
            var formJSON = {};
            formData.forEach(fd => {
                if (fd.name==="xLink[]" ){
                    formJSON['xLink'] = (formJSON['xLink']==="" || formJSON['xLink']===undefined ?"":(formJSON['xLink']+";"))+fd.value;
                }else{
                    formJSON[fd.name] = fd.value;
                }

            });
            return JSON.stringify(formJSON);
        }

        //Todo move to Adminnames??
        $(document).on('click', '.confirmOne', function (e) {
            e.preventDefault();
            var data_name = JSON.parse($(this).attr('data-name'));
            $.ajax({
                type: 'POST',
                url: '/' + YARM.sys_name + '/confirmOneWikiData',
                data: data_name,
                success: function() {
                    $(document).find('#card' + data_name.id).remove();
                },
                error: function(error) {
                    console.error('The name could not be updated in the database: ' + error);
                }
            });
        });

        $(document).on('click', '#getData', async function (e) {
            e.preventDefault();
            var names = [];
            var ids = [];
            var information = [];
            var address = [];
            var l_names = [];
            var f_names = [];

            $(document).find('.C-id').toArray().forEach(n => ids.push(n.innerHTML));
            $(document).find('.C-information').toArray().forEach(n => information.push(n.innerHTML));
            $(document).find('.C-address').toArray().forEach(n => address.push(n.innerHTML));
            $(document).find('.C-name').toArray().forEach(n => l_names.push(n.innerHTML));
            $(document).find('.C-first_name').toArray().forEach(fn => f_names.push(fn.innerHTML));
            ids.forEach((id, i) => {
                names.push({
                    id: id,
                    VIAF_id: null,
                    VIAF_search_link: null,
                    VIAF_multiple: false,
                    WIKIDATA_id: null,
                    WIKIDATA_image: null,
                    WIKIDATA_search_link: null,
                    alternative_names: null,
                    xLink: null,
                    gender: null,
                    birth_year: null,
                    death_year: null,
                    nationality: null,
                    address:address[i],
                    information: information[i],
                    ISNI_id: null,
                    name: l_names[i],
                    first_name: f_names[i],
                    checked: 'auto'
                });
            });

            $(document).find('#addDataList').prop('hidden', true);
            $(document).find('#wikiSearchLoader').prop('hidden', false);

            await getData20(names);

        });

        let nextViafRequestAt = 0;
        async function pacedViafRequest(options) {
            for (let attempt = 0; ; attempt++) {
                await new Promise(resolve => setTimeout(resolve, Math.max(0, nextViafRequestAt - Date.now())));
                nextViafRequestAt = Date.now() + 3100;
                try { return await $.ajax(options); }
                catch (error) {
                    if (error.status !== 429 || attempt >= 3) throw error;
                    const header = error.getResponseHeader && error.getResponseHeader('Retry-After');
                    const seconds = Number(header);
                    const wait = header && !Number.isFinite(seconds) ? Date.parse(header) - Date.now() : seconds * 1000;
                    nextViafRequestAt = Date.now() + Math.max(61000, Number.isFinite(wait) ? wait : 0);
                }
            }
        }

        async function getData20(names) {

            if (names.length === 0) return;

            for (const name of names) {
                try {
                    await getViaf(name);
                } catch (error) {
                    if (error.status === 429) {
                        $(document).find('#wikiSearchLoader').prop('hidden', true);
                        window.alert('VIAF is rate limited. Please wait and retry. No results have been submitted.');
                        return;
                    }
                    console.warn('VIAF lookup failed for', name.name, name.first_name, error);
                }

                try {
                    await getWiki(name);
                } catch (error) {
                    if (error.status === 429) {
                        $(document).find('#wikiSearchLoader').prop('hidden', true);
                        window.alert('VIAF is rate limited. Please wait and retry. No results have been submitted.');
                        return;
                    }
                    console.warn('Wikidata lookup failed for', name.name, name.first_name, error);
                }
            }

            const namesJSON = JSON.stringify(names);
            $(document).find('#wikidata_json').val(namesJSON);
            $(document).find('#wikidataFill').submit();
        }

       function getViaf(name) {
            var searchName = name.name + ', ' + name.first_name;
            return pacedViafRequest({
                type: 'GET',
                url: window.location.origin + '/viafAutoSuggest',
                data: {Name: searchName},
                dataType: 'json',
            }).then(async function (data) {
                    if (data.result) {
                        var personalData = data.result.filter(viaf_data => viaf_data.nametype === "personal");
                        var idsEqual = personalData.every(viaf_data => viaf_data.viafid === personalData[0].viafid);

                        if (personalData.length <= 0) {
                            console.warn("No VIAF found with name: " + searchName + '.');
                        } else if (personalData.length === 1 || idsEqual) {
                            name.VIAF_id = personalData[0].viafid;
                            name.VIAF_search_link = 'https://www.viaf.org/en/viaf/search?field=cql.any%20all&index=VIAF&searchTerms=' + encodeURIComponent(searchName);
                            await getViafData(name);
                        } else {
                            name.VIAF_multiple = true;
                            name.VIAF_search_link = 'https://www.viaf.org/en/viaf/search?field=cql.any%20all&index=VIAF&searchTerms=' + encodeURIComponent(searchName);
                            console.warn("Multiple VIAF found with name: " + searchName + '.')
                        }
                    } else {
                        console.warn("No VIAF found with name: " + searchName + '.');
                    }
            });
        }

        function getViafData(name) {
            return pacedViafRequest({
                type: 'GET',
                url: window.location.origin + '/viafGetDataWithId',
                data: {Id: String(name.VIAF_id).trim()},
                dataType: 'json',
                success: function (data) {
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
                    var viafNames = []
                    if (subfields.length > 0) {
                        subfields.forEach(s => {
                            if (Array.isArray(s)) {
                                var name = '';
                                s.forEach(si => {
                                    name = name.concat(' ' + (si.content || si['#text'] || ''));
                                });
                                // Remove trailing whitespace
                                name = name.trim();
                                viafNames.push(name);
                            } else {
                                viafNames.push(s.content || s['#text'] || '');
                            }
                        });
                    }

                    // Remove duplicate names
                    var uniqueNames = [];
                    if (viafNames.length > 0) {
                        viafNames.forEach(name => {
                            // Remove all non-ASCII characters
                            var nameNoSpecialChars = name.replace(/[^\x00-\x7F]/g, "");
                            if($.inArray(nameNoSpecialChars, uniqueNames) === -1) uniqueNames.push(name);
                        });
                    }

                    name.alternative_names = uniqueNames.join(';');

                    // Get only worldcat xLink
                    var fetchedLinks = [];
                    if (data.xLinks) {
                        if (Array.isArray(data.xLinks.xLink)) {
                            data.xLinks.xLink.forEach(x => {
                                if (typeof x === 'string') {
                                    fetchedLinks.push(x);
                                } else {
                                    fetchedLinks.push(x.content || x['#text'] || '');
                                }
                            });
                        } else {
                            var link = data.xLinks.xLink;
                            fetchedLinks = [typeof link === 'string' ? link : (link.content || link['#text'] || '')];
                        }
                    }
                    name.xLink = fetchedLinks.join(';');


                    if (data.sources) {
                        if (Array.isArray(data.sources.source)) {
                            var isni = data.sources.source.find(s => (s.content || s['#text'] || '').startsWith('ISNI'));
                            if (isni) name.ISNI_id = isni.nsid || isni['@nsid'] || '';
                        } else {
                            var source = data.sources.source;
                            if ((source.content || source['#text'] || '').startsWith('ISNI')) name.ISNI_id = source.nsid || source['@nsid'] || '';
                        }
                    }

                    if (data.nationalityOfEntity) {
                        if (Array.isArray(data.nationalityOfEntity.data)) {
                            name.nationality = data.nationalityOfEntity.data[0].text;
                        } else {
                            name.nationality = data.nationalityOfEntity.data.text;
                        }
                    }

                    name.gender = data.fixed ? data.fixed.gender : '';
                    name.birth_year = data.birthDate === '0' ? null : parseInt(data.birthDate);
                    name.death_year = data.deathDate === '0' ? null : parseInt(data.deathDate);
                },
                error: function () {
                    console.error('VIAF data lookup failed for ' + name.VIAF_id + '. Please try again later.');
                }
            });
        }

        function getWiki(name) {
            var searchName = name.first_name + ' ' + name.name;
            return $.ajax({
                type: 'GET',
                url: 'https://www.wikidata.org/w/api.php?action=wbsearchentities&format=json&language=en&type=item&continue=0&search=' + searchName,
                dataType: 'jsonp',
                success: async function (data) {
                    var searchData = data.search;
                    if (searchData.length > 0) {
                        if (searchName.toLowerCase() === searchData[0].label.toLowerCase()) {
                            name.WIKIDATA_id = searchData[0].id;
                            name.WIKIDATA_search_link = searchData[0].concepturi;
                            if (!name.VIAF_id) {
                                searchVIAF(searchName, name);
                                setTimeout(() => {
                                    if (name.VIAF_id) {
                                        getViafData(name);
                                    }
                                }, 1000);
                            }
                            getWikiData(searchName, name);
                        } else {
                            console.warn("No WIKIDATA found for name: " + searchName + '.');
                        }
                    } else {
                        console.warn("No WIKIDATA found for name: " + searchName + '.');
                    }
                },
                error: function (data) {
                    console.error("No WIKIDATA found for name: " + searchName + '.');
                }
            });
        }

        function searchVIAF(term, name) {
            try {
                const searchUrl = wdk.searchEntities({
                    search: term,
                    language: 'en',
                    limit: 1
                })
                fetch(searchUrl).then(r => r.json())
                .then(r => r.search[0].id)
                .then(id => wdk.getEntities({ids:id, props:'claims'}))
                .then(entityUrl => fetch(entityUrl))
                .then(r => r.json())
                .then(wdk.simplify.entities)
                .then(r => r[Object.keys(r)[0]].claims["P214"])
                .then(viafs => {
                    if (viafs && viafs.length > 0) {
                        name.VIAF_id = viafs[0];
                        name.VIAF_multiple = false;
                    }
                });
            } catch (error) {
                console.warn('No VIAF found in WIKIDATA for name: ' + searchName + '.');
            }
        }

        function getWikiData(searchName, name) {
            try {
                const searchUrl = wdk.searchEntities({
                    search: searchName,
                    language: 'en',
                    limit: 1
                })
                fetch(searchUrl).then(r => r.json())
                    // grab ID of the first search result
                .then(r => r.search[0].id)
                    // look up the claims for that ID
                .then(id => wdk.getEntities({ids:id, props:'claims'}))
                .then(entityUrl => fetch(entityUrl))
                .then(r => r.json())
                .then(wdk.simplify.entities)
                    // grab the "P18" (image) claims, if they exist
                .then(r => r[Object.keys(r)[0]].claims["P18"])
                    // get a URL for the first image if there is one (resized to width=300)
                .then(images => images ? wdk.getImageUrl(images[0], 300) : null)
                    .then(imageUrl => {
                        if (imageUrl) {
                            name.WIKIDATA_image = imageUrl;
                        } else {
                            console.warn('No WIKIDATA Image found for name: ' + searchName + '.');
                        }
                    }) // do something with the URL
            } catch (error) {
                console.warn('No WIKIDATA Image found for name: ' + searchName + '.');
            }
        }
     };
     $(document).ready(onready);
}(jQuery));
