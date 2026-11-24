;(function ($) {
    var onready = function () {
        $(document).on('click', '.viewCitationNames', function (e) {
            var id = $(this).attr('data-id');
            var showNames = $(this).attr('data-names')
            var citationTrigger = this;

            $.ajax({
                type: 'GET', url: '/' + YARM.sys_name + '/getNamesData?id=' + id, success: function (data) {

                    var template = $(document).find('.template');
                    $(document).find('.template_clone').remove();
                    var usedIds = [];
                    data.forEach((name, i) => {
                        if (!usedIds.includes(name.id)) {
                            usedIds.push(name.id);
                            var clone = template.clone();
                            if (name.information || name.address || name.VIAF_id || name.WIKIDATA_id) {
                                clone.find('.fa-info-circle').attr('hidden', false);
                            }
                            clone.attr('hidden', false);
                            clone.removeClass('template');
                            clone.addClass('template_clone')
                            clone.find('.btn-link').attr('data-target', '#collapse' + i);
                            clone.find('.btn-link').attr('aria-controls', i);
                            clone.find('.collapse').attr('id', 'collapse' + i);
                            clone.find('.collapse').attr('aria-labelledby', i);
                            var expanded = false;
                            clone.find('.collapse').toggleClass('show', expanded);
                            clone.find('.btn-link').attr('aria-expanded', expanded ? 'true' : 'false');
                            if (!name.information) clone.find('.person-information-section').remove();
                            var hasBiography = name.person_information_html && $('<div>').html(name.person_information_html).find('.editor-biography').length > 0;
                            clone.find('.biography-badge').prop('hidden', !hasBiography);

                            if (name.first_name == null) {
                                clone.find('.name_title').text(name.name);
                            } else {
                                clone.find('.name_title').text(name.first_name + ' ' + name.name);
                            }

                            for (var attr in name) {
                                if (attr === 'person_information_html') continue;
                                if (attr === 'information' && typeof name.person_information_html === 'string') {
                                    clone.find('.information').html(name.person_information_html);
                                    continue;
                                }
                                if (name[attr]) {
                                    if (attr == 'gender') {
                                        var genderHtml;
                                        switch (name[attr]) {
                                            case 'a':
                                                genderHtml = 'Female';
                                                break;
                                            case 'b':
                                                genderHtml = 'Male';
                                                break;
                                            case 'c':
                                                genderHtml = 'Other';
                                                break;
                                            default:
                                                genderHtml = 'Unknown';
                                                break;
                                        }
                                        clone.find('.' + attr).html(genderHtml);
                                    } else if (attr == 'WIKIDATA_image') {
                                        clone.find('.' + attr).replaceWith('<a href="' + name[attr] + '" target="_blank" class="ml-2 ' + attr + '"><img src="' + name[attr] + '" alt="' + name['first_name'] + ' ' + name['name'] + '" height="100px"></a>');
                                    } else if (attr == 'xLink') {
                                        clone.find('.' + attr).replaceWith('<ul class="xLink"></ul>');
                                        name[attr].split(';').forEach(xLink => {
                                            clone.find('.' + attr).append('<li><a href="' + xLink + '" target="_blank">' + xLink + '</a></li>')
                                        });
                                    } else if (attr == 'VIAF_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://viaf.org/viaf/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'WIKIDATA_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://www.wikidata.org/wiki/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'ISNI_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://isni.org/isni/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'GND_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://lobid.org/gnd/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else {
                                        clone.find('.' + attr).html(name[attr]);
                                    }
                                } else {
                                    clone.find('.' + attr).parent().remove();
                                }
                            }
                            clone.appendTo($(document).find('#accordion'));
                        }
                    });
                    $('#modal').modal('show');
                    if (showNames == 'true') {
                        $('#header1').attr('hidden', false);
                        $('#header2').attr('hidden', true);
                    } else {
                        $('#header1').attr('hidden', true);
                        $('#header2').attr('hidden', false);
                    }
                    //$('.titleNames').html('People contributing to this ref');

                    $(document).trigger('yarm:citation-info-opened', [{
                        trigger: citationTrigger,
                        id: id
                    }]);

                }, error: function (error) {
                    console.error('No names found for Ref id: ' + id);
                }
            })
        });
    };
    $(document).ready(onready);
}(jQuery));
