<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:template match="* | /">
		<xsl:apply-templates select="*"/>
	</xsl:template>

	<xsl:template match="DataSet">
		<xsl:if test="position() = '1'">
			<xsl:value-of select="$startCollection" disable-output-escaping="yes"/>
		</xsl:if>
		<xsl:variable name="DSnr" select="position()"/>
		<xsl:choose>
			<xsl:when test="$input = 'YARM' and normalize-space(./mods_id) != ''">
				<xsl:value-of select="concat(substring-before($startMods, '&gt;'), ' ID=&quot;', ./mods_id, '&quot;&gt;&#xa;')"/>
			</xsl:when>
			<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $Id]">
				<xsl:value-of select="concat(substring($startMods, 1, 19), ' ID = &quot;YARM_', /Collection/DataSet[$DSnr]//*[local-name() = $Id], '&quot;&gt;&#xa;')"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="concat($startMods, '&#xa;')"/>
			</xsl:otherwise>
		</xsl:choose>


		<xsl:if test="/Collection/DataSet[$DSnr]//*[local-name() = $ti]">
			<xsl:call-template name="showNodeTI">
				<xsl:with-param name="ti" select="$ti"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:if>


		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $aut]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$aut"/>
				<xsl:with-param name="Code" select="'aut'"/>
				<xsl:with-param name="Text" select="'author'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>
		
		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $ctb]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$ctb"/>
				<xsl:with-param name="Code" select="'ctb'"/>
				<xsl:with-param name="Text" select="'contributor'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>
		
		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $trl]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$trl"/>
				<xsl:with-param name="Code" select="'trl'"/>
				<xsl:with-param name="Text" select="'translator'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $edt]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$edt"/>
				<xsl:with-param name="Code" select="'edt'"/>
				<xsl:with-param name="Text" select="'editor'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $pro]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$pro"/>
				<xsl:with-param name="Code" select="'pro'"/>
				<xsl:with-param name="Text" select="'producer'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $act]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$act"/>
				<xsl:with-param name="Code" select="'act'"/>
				<xsl:with-param name="Text" select="'actor'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $aus]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$aus"/>
				<xsl:with-param name="Code" select="'aus'"/>
				<xsl:with-param name="Text" select="'screenwriter'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $cmp]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$cmp"/>
				<xsl:with-param name="Code" select="'com'"/>
				<xsl:with-param name="Text" select="'composer'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $act]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$act"/>
				<xsl:with-param name="Code" select="'act'"/>
				<xsl:with-param name="Text" select="'actor'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>


		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $chr]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$chr"/>
				<xsl:with-param name="Code" select="'chr'"/>
				<xsl:with-param name="Text" select="'choreographer'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $dir]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$dir"/>
				<xsl:with-param name="Code" select="'dir'"/>
				<xsl:with-param name="Text" select="'director'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $ill]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$ill"/>
				<xsl:with-param name="Code" select="'ill'"/>
				<xsl:with-param name="Text" select="'illustrator'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $aui]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$aui"/>
				<xsl:with-param name="Code" select="'aui'"/>
				<xsl:with-param name="Text" select="'Author of preface/postface'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $c41]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$c41"/>
				<xsl:with-param name="Code" select="'c41'"/>
				<xsl:with-param name="Text" select="'Corporate author'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $c42]">
			<xsl:call-template name="showNodePersonal">
				<xsl:with-param name="aut" select="$c42"/>
				<xsl:with-param name="Code" select="'c42'"/>
				<xsl:with-param name="Text" select="'Conference'"/>
				<xsl:with-param name="DSnr" select="$DSnr"/>
				<xsl:with-param name="nr" select="position()"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:choose>
			<!--Show originInfo if container = empty-->
			<xsl:when test="not(/Collection/DataSet[$DSnr]//*[local-name() = $jo])">
				<xsl:call-template name="showOriginInfo">
					<xsl:with-param name="cy" select="$cy"/>
					<xsl:with-param name="pb" select="$pb"/>
					<xsl:with-param name="py" select="$py"/>
					<xsl:with-param name="et" select="$et"/>
				</xsl:call-template>
			</xsl:when>
		</xsl:choose>


		<xsl:if test="/Collection/DataSet[$DSnr]//*[local-name() = $ty]">
			<xsl:call-template name="showNodeTY">
				<xsl:with-param name="ty" select="$ty"/>
				<xsl:with-param name="input" select="$input"/>
			</xsl:call-template>
		</xsl:if>

		<xsl:if test="
				/Collection/DataSet[$DSnr]//*[local-name() = $la]
				or not(/Collection/DataSet[$DSnr]//*[local-name() = $la])">
			<xsl:call-template name="showNodeLA">
				<xsl:with-param name="la" select="$la"/>
			</xsl:call-template>
		</xsl:if>


		<xsl:if test="/Collection/DataSet[$DSnr]//*[local-name() = $c6] and not(/Collection/DataSet[$DSnr]//*[local-name() = $jo])">
			<xsl:call-template name="showNodeC6">
				<xsl:with-param name="c6" select="$c6"/>
			</xsl:call-template>
		</xsl:if>

		<xsl:if test="/Collection/DataSet[$DSnr]//*[local-name() = $ab]">
			<xsl:call-template name="showNodeAB">
				<xsl:with-param name="ab" select="$ab"/>
			</xsl:call-template>
		</xsl:if>

		<xsl:if test="/Collection/DataSet[$DSnr]//*[local-name() = $u2]">
			<xsl:call-template name="showNodeU2">
				<xsl:with-param name="u2" select="$u2"/>
			</xsl:call-template>
		</xsl:if>

		<!-- Export source modification time independently of bibliographic notes. -->
		<xsl:if test="$input = 'YARM' and normalize-space(./modified_date) != ''">
			<xsl:text>&lt;recordInfo&gt;&lt;recordChangeDate encoding=&quot;iso8601&quot;&gt;</xsl:text>
			<xsl:value-of select="./modified_date"/>
			<xsl:text>&lt;/recordChangeDate&gt;&lt;/recordInfo&gt;&#xa;</xsl:text>
			<xsl:text>&lt;note type=&quot;source modification&quot;&gt;Exported from YARM, last modified on </xsl:text>
			<xsl:value-of select="./modified_date"/>
			<xsl:text>&lt;/note&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:choose>
			<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $n1]">
				<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $n1]">
					<xsl:call-template name="showNodeN1">
						<xsl:with-param name="n1" select="$n1"/>
						<xsl:with-param name="nr" select="position()"/>
						<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
						<xsl:with-param name="nodeValue" select="''"/>
					</xsl:call-template>
				</xsl:for-each>
			</xsl:when>
		</xsl:choose>

		<!--Show comments as notes-->
		<xsl:if test="normalize-space(./mods_classification) != ''">
			<xsl:text>&lt;note type=&quot;local classification&quot;&gt;</xsl:text>
			<xsl:value-of select="./mods_classification"/>
			<xsl:text>&lt;/note&gt;&#xa;</xsl:text>
		</xsl:if>

		<!--Comments???-->

		<!--Show comments as notes-->

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $kw]">
			<xsl:call-template name="showNodeKW">
				<xsl:with-param name="kw" select="$kw"/>
				<xsl:with-param name="nr" select="position()"/>
				<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $m3]">
			<xsl:call-template name="showNodeM3">
				<xsl:with-param name="m3" select="$m3"/>
				<xsl:with-param name="nr" select="position()"/>
				<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $id]">
			<xsl:call-template name="showNodeID">
				<xsl:with-param name="id" select="$id"/>
				<xsl:with-param name="nr" select="position()"/>
				<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $doi]">
			<xsl:call-template name="showNodeTypedIdentifier">
				<xsl:with-param name="tag" select="$doi"/>
				<xsl:with-param name="type" select="'DOI'"/>
				<xsl:with-param name="nr" select="position()"/>
				<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
			</xsl:call-template>
		</xsl:for-each>

		<xsl:for-each select="/Collection/DataSet[$DSnr]//*[local-name() = $doiLong]">
			<xsl:call-template name="showNodeTypedIdentifier">
				<xsl:with-param name="tag" select="$doiLong"/>
				<xsl:with-param name="type" select="'DOI'"/>
				<xsl:with-param name="nr" select="position()"/>
				<xsl:with-param name="nrDS" select="count(../preceding-sibling::*) + 1"/>
			</xsl:call-template>
		</xsl:for-each>
		<xsl:for-each select="bibliographic_identifiers/DataSet">
			<xsl:text>&lt;identifier type=&quot;</xsl:text>
			<xsl:value-of select="kind"/>
			<xsl:text>&quot;&gt;</xsl:text>
			<xsl:value-of select="value"/>
			<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
		</xsl:for-each>

		<xsl:choose>
			<xsl:when
				test="
					/Collection/DataSet[$DSnr]//*[local-name() = $av]
					| /Collection/DataSet[$DSnr]//*[local-name() = $c1]
					| /Collection/DataSet[$DSnr]//*[local-name() = $ur]">
				<xsl:call-template name="showNodeLocation">
					<xsl:with-param name="av" select="$av"/>
					<xsl:with-param name="c1" select="$c1"/>
					<xsl:with-param name="ur" select="$ur"/>
					<xsl:with-param name="usr" select="$user"/>
				</xsl:call-template>
			</xsl:when>
			<xsl:otherwise/>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="normalize-space(./*[local-name() = $c2]) != ''">
				<xsl:call-template name="showNodeC2">
					<xsl:with-param name="c2" select="$c2"/>
					<xsl:with-param name="usr" select="$user"/>
				</xsl:call-template>
			</xsl:when>
			<xsl:otherwise/>
		</xsl:choose>


		<!--Generate related Item otherVersion-->
		<xsl:choose>
			<xsl:when test="not(./mods_emit_original = 'no') and /Collection/DataSet[$DSnr]//*[(local-name() = $c3 or local-name() = $op or local-name() = $la2 or local-name() = $c5 or local-name() = $cy1) and normalize-space(.) != '']">
				<xsl:call-template name="showRelatedotherVersion">
					<xsl:with-param name="op" select="$op"/>
					<xsl:with-param name="c3" select="$c3"/>
					<xsl:with-param name="la2" select="$la2"/>
				</xsl:call-template>
			</xsl:when>
		</xsl:choose>

		<!--Generate relatedItem type = host
		Container (JO) != empty-->

		<xsl:choose>
			<xsl:when
				test="
					((/Collection/DataSet[$DSnr]//*[local-name() = $vl]
					| /Collection/DataSet[$DSnr]//*[local-name() = $is]
					| /Collection/DataSet[$DSnr]//*[local-name() = $c6]
					| /Collection/DataSet[$DSnr]//*[local-name() = $py]
					)
					and
					/Collection/DataSet[$DSnr]//*[local-name() = $jo])">
				<xsl:call-template name="showRelatedHost">
					<xsl:with-param name="vl" select="$vl"/>
					<xsl:with-param name="is" select="$is"/>
					<xsl:with-param name="c6" select="$c6"/>
					<xsl:with-param name="jo" select="$jo"/>
					<xsl:with-param name="c3" select="$c3"/>
					<xsl:with-param name="py" select="$py"/>
					<xsl:with-param name="et" select="$et"/>
					<xsl:with-param name="c4" select="$c4"/>
				</xsl:call-template>
			</xsl:when>
		</xsl:choose>


		<!--Generate related item type series-->
		<xsl:choose>
			<xsl:when test="
					(/Collection/DataSet[$DSnr]//*[local-name() = $c8]
					| /Collection/DataSet[$DSnr]//*[local-name() = $c0]
					)">
				<xsl:call-template name="showRelatedSeries">
					<xsl:with-param name="c8" select="$c8"/>
					<xsl:with-param name="c0" select="$c0"/>
				</xsl:call-template>
			</xsl:when>
		</xsl:choose>

		<xsl:value-of select="$endMods" disable-output-escaping="yes"/>
		<xsl:if test="position() = last()">
			<xsl:value-of select="$endCollection" disable-output-escaping="yes"/>
		</xsl:if>
	</xsl:template>


</xsl:stylesheet>
