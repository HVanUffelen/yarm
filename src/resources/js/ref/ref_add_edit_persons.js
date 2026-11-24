;(function($) {
    var onready = function() {

        var activateAutocomplete = function (input) {
            if (typeof input.data('autocomplete-url') === "undefined")
                return;
            // documentation
            // https://www.npmjs.com/package/bootstrap-3-typeahead
            input.typeahead({
                changeInputOnSelect: false,
                minLenght: 3,
                items: 'all',
                delay: 500,
                autoSelect: false,
                matcher: function (item) {
                    return true;
                },
                displayText: function (item) {

                    var dates = '';

                    if (item.birth_year != null) {
                        dates = item.birth_year
                        if (item.death_year != null) {
                            dates = dates + '-' + item.death_year
                        } else {
                            dates = dates + '-'
                        }
                    } else {
                        if (item.death_year != null) {
                            dates = dates + '-' + item.death_year
                        }
                    }

                    if (item.information != null) {
                        if (dates == '') {
                            dates = item.information
                        } else {
                            dates = dates + ', ' + item.information
                        }

                    }


                    var ids = " (YID: " + item.id

                    if (item.VIAF_id != null) {
                        ids = ids + ", VID: " + item.VIAF_id
                    }

                    if (item.WIKIDATA_id != null) {
                        ids = ids + ", WID: " + item.WIKIDATA_id
                    }

                    ids = ids + ")"

                    if (dates == ''){
                        return item.name + ", " + item.first_name + ids;
                    } else {
                        return item.name + ", " + item.first_name + " (" + dates + ")" + ids;
                    }


                },
                afterSelect: function (item) {
                    input.val(item.name);

                    if (typeof input.data('autocomplete-with-firstname') !== "undefined") {
                        input.siblings('.autocomplete-firstname').val(item.first_name);
                    }

                    input.siblings('.autocomplete-id').val(item.id);
                    input.siblings('.edit-btn').prop('disabled', false);

                    for (var attr in item) {
                        if (attr != 'id' && attr != 'name' && attr != 'first_name' && attr != 'checked' && attr != 'auto_success' && attr != 'created_at' && attr != 'updated_at') {
                            if (item[attr] != null && item[attr] != '') {
                                input.siblings('.edit-btn').removeClass('text-primary');
                                input.siblings('.edit-btn').hasClass('text-success') ? undefined : input.siblings('.edit-btn').addClass('text-success');
                            }
                        }
                    }
                },

                sorter: function (items) {
                    return items;
                },

                source: function (query, process) {
                    return $.get(input.data('autocomplete-url'), {query: query}, function (data) {
                        return process(data);
                    });
                }
            });
        };

        $(document).on('input', '.edit, .autocomplete-firstname', function () {
            var row = $(this).parent();
            row.find('.autocomplete-id').val('');
            row.find('.edit-btn').prop('disabled', true);
        });


        $(function () {


            var resetIndex = function (persons, role) {
                var index = 1;
                persons.find('.' + role).each(function () {
                    var surname = $(this);
                    surname.find('.' + role + '_surname').attr('id', role + '_surname_' + index);
                    surname.find('.' + role + '_label_surname').attr('for', role + '_surname_' + index);
                    index += 1;
                });

                index = 1;
                persons.find('.' + role).each(function () {
                    var first_name = $(this);
                    first_name.find('.' + role + '_first_name').attr('id', role + '_first_name_' + index);
                    first_name.find('.' + role + '_label_firstname').attr('for', role + '_first_name_' + index);
                    index += 1;
                });
            }

            $(document).on('click', '.person-author .add-author', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-author');
                var clone = persons.find('.author:first').clone();
                clone.find('.author_surname').val('');
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.author_first_name').val('');
                clone.find('.author_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-author').prop('hidden', true);
                clone.find('.remove-author').prop('hidden', false);
                clone.find('.author_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'author');
            })

            $(document).on('click', '.person-author .remove-author', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-author');
                var person = button.parents('.author');
                person.remove();
                resetIndex(persons, 'author');
                return false;
            });

            $(document).on('click', '.person-contributor .add-contributor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-contributor');
                var clone = persons.find('.contributor:first').clone();
                clone.find('.contributor_surname').val('');
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.contributor_first_name').val('');
                clone.find('.contributor_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-contributor').prop('hidden', true);
                clone.find('.remove-contributor').prop('hidden', false);
                clone.find('.contributor_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'contributor');
            })

            $(document).on('click', '.person-contributor .remove-contributor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-contributor');
                var person = button.parents('.contributor');
                person.remove();
                resetIndex(persons, 'contributor');
                return false;
            });

            $(document).on('click', '.person-editor .add-editor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-editor');
                var clone = persons.find('.editor:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.editor_surname').val('');
                clone.find('.editor_first_name').val('');
                clone.find('.editor_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-editor').prop('hidden', true);
                clone.find('.remove-editor').prop('hidden', false);
                clone.find('.editor_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons, 'editor');
            })

            $(document).on('click', '.person-editor .remove-editor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-editor');
                var person = button.parents('.editor');
                person.remove();
                resetIndex(persons,'editor');
                return false;
            });

            $(document).on('click', '.person-corporate .add-corporate', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-corporate');
                var clone = persons.find('.corporate:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.corporate_surname').val('');
                clone.find('.corporate_first_name').val('');
                clone.find('.corporate_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-corporate').prop('hidden', true);
                clone.find('.remove-corporate').prop('hidden', false);
                clone.find('.corporate_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'corporate');
            })

            $(document).on('click', '.person-corporate .remove-corporate', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-corporate');
                var person = button.parents('.corporate');
                person.remove();
                resetIndex(persons, 'corporate');
                return false;
            });

            $(document).on('click', '.person-translator .add-translator', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-translator');
                var clone = persons.find('.translator:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.translator_surname').val('');
                clone.find('.translator_first_name').val('');
                clone.find('.translator_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-translator').prop('hidden', true);
                clone.find('.remove-translator').prop('hidden', false);
                clone.find('.translator_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'translator');
            })

            $(document).on('click', '.person-translator .remove-translator', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-translator');
                var person = button.parents('.translator');
                person.remove();
                resetIndex(persons,'translator');
                return false;
            });

            $(document).on('click', '.person-illustrator .add-illustrator', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-illustrator');
                var clone = persons.find('.illustrator:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.illustrator_surname').val('');
                clone.find('.illustrator_first_name').val('');
                clone.find('.illustrator_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-illustrator').prop('hidden', true);
                clone.find('.remove-illustrator').prop('hidden', false);
                clone.find('.illustrator_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons, 'illustrator');
            })

            $(document).on('click', '.person-illustrator .remove-illustrator', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-illustrator');
                var person = button.parents('.illustrator');
                person.remove();
                resetIndex(persons,'illustrator');
                return false;
            });

            $(document).on('click', '.person-preface_postface .add-preface_postface', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-preface_postface');
                var clone = persons.find('.preface_postface:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.preface_postface_surname').val('');
                clone.find('.preface_postface_first_name').val('');
                clone.find('.preface_postface_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-preface_postface').prop('hidden', true);
                clone.find('.remove-preface_postface').prop('hidden', false);
                clone.find('.preface_postface_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'preface_postface');
            })

            $(document).on('click', '.person-preface_postface .remove-preface_postface', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-preface_postface');
                var person = button.parents('.preface_postface');
                person.remove();
                resetIndex(persons,'preface_postface');
                return false;
            });

            $(document).on('click', '.person-actor .add-actor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-actor');
                var clone = persons.find('.actor:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.actor_surname').val('');
                clone.find('.actor_first_name').val('');
                clone.find('.actor_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-actor').prop('hidden', true);
                clone.find('.remove-actor').prop('hidden', false);
                clone.find('.actor_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'actor');
            })

            $(document).on('click', '.person-actor .remove-actor', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-actor');
                var person = button.parents('.actor');
                person.remove();
                resetIndex(persons,'actor');
                return false;
            });

            $(document).on('click', '.person-composer .add-composer', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-composer');
                var clone = persons.find('.composer:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.composer_surname').val('');
                clone.find('.composer_first_name').val('');
                clone.find('.composer_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-composer').prop('hidden', true);
                clone.find('.remove-composer').prop('hidden', false);
                clone.find('.composer_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'composer');
            })

            $(document).on('click', '.person-composer .remove-composer', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-composer');
                var person = button.parents('.composer');
                person.remove();
                resetIndex(persons,'composer');
                return false;
            });

            $(document).on('click', '.person-txtwriter .add-txtwriter', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-txtwriter');
                var clone = persons.find('.txtwriter:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.txtwriter_surname').val('');
                clone.find('.txtwriter_first_name').val('');
                clone.find('.txtwriter_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-txtwriter').prop('hidden', true);
                clone.find('.remove-txtwriter').prop('hidden', false);
                clone.find('.txtwriter_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'txtwriter');
            })

            $(document).on('click', '.person-txtwriter .remove-txtwriter', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-txtwriter');
                var person = button.parents('.txtwriter');
                person.remove();
                resetIndex(persons,'txtwriter');
                return false;
            });

            $(document).on('click', '.person-director .add-director', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-director');
                var clone = persons.find('.director:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.director_surname').val('');
                clone.find('.director_first_name').val('');
                clone.find('.director_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-director').prop('hidden', true);
                clone.find('.remove-director').prop('hidden', false);
                clone.find('.director_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'director');
            })

            $(document).on('click', '.person-director .remove-director', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-director');
                var person = button.parents('.director');
                person.remove();
                resetIndex(persons,'director');
                return false;
            });

            $(document).on('click', '.person-producer .add-producer', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-producer');
                var clone = persons.find('.producer:first').clone();
                activateAutocomplete(clone.find('input.typeahead'));
                clone.find('.producer_surname').val('');
                clone.find('.producer_first_name').val('');
                clone.find('.producer_id').val(null);
                clone.find('.edit-btn').removeClass('text-success');
                clone.find('.edit-btn').hasClass('text-primary') ? undefined : clone.find('.edit-btn').addClass('text-primary');
                clone.find('.edit-btn').attr('disabled', true);
                clone.find('.add-producer').prop('hidden', true);
                clone.find('.remove-producer').prop('hidden', false);
                clone.find('.producer_label_surname').html('');
                clone.appendTo(persons);
                resetIndex(persons,'producer');
            })

            $(document).on('click', '.person-producer .remove-producer', function (e) {
                e.preventDefault();
                var button = $(this);
                var persons = button.parents('.person-producer');
                var person = button.parents('.producer');
                person.remove();
                resetIndex(persons, 'producer');
                return false;
            });
        });

        $('input.typeahead.edit').each(function () {
            activateAutocomplete($(this));
        });

    }
    $(document).ready(onready);
}(jQuery));
