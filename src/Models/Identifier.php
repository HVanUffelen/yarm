<?php

namespace Yarm\Yarm\Models;

use Yarm\Yarm\Http\Controllers\DownloadController;
use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ReferenceDataResolver;

class Identifier extends Model
{
    //protected $primaryKey='identifier_id';
    //public $timestamps = false;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $resolver = app(ReferenceDataResolver::class);
        if (!$this->getAttribute('identifier_type_id')) {
            $this->setAttribute('identifier_type_id', $resolver->identifierTypeId('PID'));
        }
        if (!$this->getAttribute('license_id')) {
            $this->setAttribute('license_id', $resolver->licenseId('All rights reserved'));
        }
    }


    public static function getIdentifiers($id)
    {
        $data = Identifier::where('ref_id', $id)->get();
        return $data;
    }

    private static function getLicenses()
    {
        $data = \Yarm\Yarm\Models\License::where('enabled','true')->get()->toArray();
        return $data;
    }

    public static function prepareDataInfoRecord($id)
    {
        $result = self::getDataInfoRecord(self::getIdentifiers($id), self::getLicenses());
        $data = DownloadController::buildLinksInfoRecord($result, $id);
        return $data;
    }

    public static function createIdentifiersFilesInfo($ref)
    {
        $IdentifierFilesTxt = '';
        $elements = ['Identifiers: ','Files: '];

        $numberOfIdentifiers=count($ref->identifiers);
        if (auth()->user()?->isWebsite())
            $numberOfFiles = $ref->files->filter(fn ($file) => File::isVisibleToWebsite($file))->count();
        else
            $numberOfFiles = $ref->files->count();

        $amount = [$numberOfIdentifiers, $numberOfFiles];
        $start = true;
        for ($i = 0; $i <= 1; $i++) {
            if ($amount[$i] > 0){
                if ($start == true){
                    $start = false;
                    $IdentifierFilesTxt .= $elements[$i] . $amount[$i];
                }
                else
                    $IdentifierFilesTxt .= ', ' . $elements[$i] . $amount[$i];
            }

        }

        return $IdentifierFilesTxt;
    }

    /**
     * @param $resultSetIDs
     * @param $licenses
     * @return array
     */
    private static function getDataInfoRecord($resultSetIDs, $licenses)
    {
        $URLRecord = array();
        $i = 0;
        $resolver = app(ReferenceDataResolver::class);
        $repositoryTypeIds = $resolver->ids('identifier_type', ['PID', 'PID-TEI XML']);
        $linkTypeIds = $resolver->ids('identifier_type', ['url', 'urn']);

        foreach ($resultSetIDs as $data) {

            $identifierType = Identifier_type::where('id', '=', $data['identifier_type_id'])->value('name')
                ?? ('Unknown identifier type #' . $data['identifier_type_id']);

            if (in_array((int) $data['identifier_type_id'], $repositoryTypeIds, true)) {
                $URLRecord = app(ExtensionRegistry::class)->apply(
                    'repository.identifier-record',
                    $URLRecord,
                    $licenses,
                    $identifierType,
                    $data,
                    $i
                );
            }
            if (in_array((int) $data['identifier_type_id'], $linkTypeIds, true)) {
                $URLRecord['Links'][$i]['Type'][] = $identifierType;
                $URLRecord['Links'][$i]['Value'][] = $data['value'];
                if (isset($data['id']))
                    $URLRecord['Links'][$i]['identifierId'][] = $data['id'];
                $URLRecord['Links'][$i]['Comment'][] = $data['comment'];
                //only search for licence if not null
                if ($data['license_id']) {
                    $licenseIndex = array_search($data['license_id'], array_column($licenses, 'id'));
                    $licenseName = ($licenseIndex !== false && isset($licenses[$licenseIndex]['name']))
                        ? $licenses[$licenseIndex]['name']
                        : ('Unknown license #' . $data['license_id']);
                    $URLRecord['Links'][$i]['License'][] = $licenseName;
                }
            } else {
                $URLRecord['Identifiers'][$i]['Type'][] = $identifierType;
                $URLRecord['Identifiers'][$i]['Value'][] = $data['value'];
                if (isset($data['Identifiers']))
                    $URLRecord['Identifiers'][$i]['identifierId'][] = $data['id'];
                $URLRecord['Identifiers'][$i]['Comment'][] = $data['comment'];
            }
            $i++;
        }

        return $URLRecord;
    }


}
