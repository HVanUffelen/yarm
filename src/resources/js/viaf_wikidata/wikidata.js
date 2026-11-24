const wdk = WBK({
    instance: "https://www.wikidata.org",
    sparqlEndpoint:"https://query.wikidata.org/sparql"
});

;(function ($) {
    var onready = function () {
        // Search WIKIDATA ID
        $(document).on('click', '.search-WIKIDATA_id, #search-WIKIDATA_id', function (e) {
            e.preventDefault();
            var form = $(this).parents('form');
            var error = form.find('#wikiSearchError');
            var errorMessage = form.find('#wikiSearchErrorMessage');
            var result = form.find('#wikiSearchResult');
            var resultMessage = form.find('#wikiSearchResultMessage');
            var viafWarn = form.find('#wikiViafWarning');
            var WIKI_id_input = form.find('#WIKIDATA_id');
            var loader = form.find('#wikiSearchLoader');
            var formData = form.serializeArray();
            var surname = formData.find(d => d.name == "name").value.trim();
            var first_name = formData.find(d => d.name == "first_name").value.trim();

            error.prop('hidden', true);
            result.prop('hidden', true);
            loader.prop('hidden', true);
            viafWarn.prop('hidden', true);

            if (surname) {
                loader.prop('hidden', false);
                var searchName = first_name + ' ' + surname;
                $.ajax({
                    type: 'GET',
                    url: 'https://www.wikidata.org/w/api.php?action=wbsearchentities&format=json&language=en&type=item&continue=0&search=' + searchName,
                    dataType: 'jsonp',
                    success: function (data) {
                        var searchData = data.search;
                        loader.prop('hidden', true);
                        if (searchData.length > 0) {
                            if (searchName.toLowerCase() === searchData[0].label.toLowerCase()) {
                                result.prop('hidden', false);
                                error.prop('hidden', true);
                                WIKI_id_input.val(searchData[0].id);
                                resultMessage.children('#wiki-name').html(searchData[0].label);
                                resultMessage.children('#wiki-search-link').prop('href', searchData[0].concepturi);
                            } else {
                                error.prop('hidden', false);
                                errorMessage.html("No WIKIDATA found for name: " + searchName + '.');
                            }
                        } else {
                            error.prop('hidden', false);
                            errorMessage.html("No WIKIDATA found for name: " + searchName + '.');
                        }
                    },
                    error: function (data) {
                        loader.prop('hidden', true);
                        error.prop('hidden', false);
                        errorMessage.html("No WIKIDATA found for name: " + searchName + '.');
                    }
                });
            } else {
                error.prop('hidden', false);
                errorMessage.html("Enter name (and first name for better results).");
            }
        });

        $(document).on('click', '.search-WIKIDATA_image, #search-WIKIDATA_image', function (e) {
            var form = $(this).parents('form');
            var success = form.find('#wikiSearchDataSuccess');
            var error = form.find('#wikiSearchDataError');
            var errorMessage = form.find('#wikiSearchDataErrorMessage');
            var loader = form.find('#wikiSearchDataLoader');
            var viafWarn = form.find('#wikiViafWarning');

            var formData = form.serializeArray();
            var WIKIDATA_id = formData.find(d => d.name == "WIKIDATA_id").value.trim();

            error.prop('hidden', true);
            success.prop('hidden', true);
            viafWarn.prop('hidden', true);

            if (WIKIDATA_id) {
                loader.prop('hidden', false);
                try {
                    searchVIAF(WIKIDATA_id, 'en', form);
                    searchGND(WIKIDATA_id, 'en', form);
                    searchImage(WIKIDATA_id, 'en', form);
                    searchORCID(WIKIDATA_id, 'en', form);
                    error.prop('hidden', true);
                } catch (error) {
                    loader.prop('hidden', true);
                    error.prop('hidden', false);
                    errorMessage.html('No data found for WIKIDATA ID: ' + WIKIDATA_id.trim() + '.');
                }
            } else {
                error.prop('hidden', false);
                errorMessage.html("Enter WIKIDATA ID.");
            }
        });

        function searchVIAF(term, lang, form) {
            var VIAF_id_input = form.find('#VIAF_id');
            var VIAF_id = form.serializeArray().find(d => d.name == "VIAF_id").value.trim();
            var viafWarn = form.find('#wikiViafWarning');
            var viafWarnMessage = form.find('#wikiViafWarningMessage');
            const searchUrl = wdk.searchEntities({
                search: term,
                language: lang,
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
                    if (VIAF_id != '' && VIAF_id != viafs[0]) {
                        viafWarn.prop('hidden', false);
                        viafWarnMessage.children('span').html(viafs[0]);
                    } else {
                        VIAF_id_input.val(viafs[0]);
                    }
                }
                return true;
            });
            return false;
        }

        function searchGND(term, lang, form) {
            var GND_id_input = form.find('#GND_id');
            var GND_id = form.serializeArray().find(d => d.name == "GND_id").value.trim();
            var viafWarn = form.find('#wikiGNDWarning');
            var viafWarnMessage = form.find('#wikiGNDWarningMessage');
            const searchUrl = wdk.searchEntities({
                search: term,
                language: lang,
                limit: 1
            })
            fetch(searchUrl).then(r => r.json())
                .then(r => r.search[0].id)
                .then(id => wdk.getEntities({ids:id, props:'claims'}))
                .then(entityUrl => fetch(entityUrl))
                .then(r => r.json())
                .then(wdk.simplify.entities)
                .then(r => r[Object.keys(r)[0]].claims["P227"])
                .then(viafs => {

                    if (viafs && viafs.length > 0) {
                        if (GND_id != '' && GND_id != viafs[0]) {
                            viafWarn.prop('hidden', false);
                            viafWarnMessage.children('span').html(viafs[0]);
                        } else {
                            GND_id_input.val(viafs[0]);
                        }
                    }
                    return true;
                });
            return false;
        }

        function searchORCID(term, lang, form) {
            var ORCID_id_input = form.find('#ORCID_id');
            var ORCID_id = form.serializeArray().find(d => d.name == "ORCID_id").value.trim();
            var viafWarn = form.find('#wikiORCIDWarning');
            var viafWarnMessage = form.find('#wikiORCIDWarningMessage');
            const searchUrl = wdk.searchEntities({
                search: term,
                language: lang,
                limit: 1
            })
            fetch(searchUrl).then(r => r.json())
                .then(r => r.search[0].id)
                .then(id => wdk.getEntities({ids:id, props:'claims'}))
                .then(entityUrl => fetch(entityUrl))
                .then(r => r.json())
                .then(wdk.simplify.entities)
                .then(r => r[Object.keys(r)[0]].claims["P496"])
                .then(viafs => {
                    if (viafs && viafs.length > 0) {
                        if (ORCID_id != '' && ORCID_id != viafs[0]) {
                            viafWarn.prop('hidden', false);
                            viafWarnMessage.children('span').html(viafs[0]);
                        } else {
                            ORCID_id_input.val(viafs[0]);
                        }
                    }
                    return true;
                });
            return false;
        }

        // Direct Wikidata search
        function searchImage(term, lang, form) {
            var success = form.find('#wikiSearchDataSuccess');
            var loader = form.find('#wikiSearchDataLoader');
            var WIKI_image_input = form.find('#WIKIDATA_image');
            const searchUrl = wdk.searchEntities({
                search: term,
                language: lang,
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
                    WIKI_image_input.val(imageUrl);
                    loader.prop('hidden', true);
                    success.prop('hidden', false);
                    return true;
                }) // do something with the URL
            return false;
        };
     };
     $(document).ready(onready);
}(jQuery));
