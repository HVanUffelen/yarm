<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<!--templates!-->

	<xsl:template name="showNodeTI">
		<xsl:param name="ti"/>
		<xsl:param name="DSnr"/>
		<xsl:param name="nr"/>
		<xsl:text>&lt;titleInfo&gt;&#xa;</xsl:text>
		<xsl:choose>
			<xsl:when test="$input = 'YARM'">
				<xsl:text>&lt;title&gt;</xsl:text>
				<xsl:value-of select="./*[name() = $ti]"/>
				<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
				<xsl:if test="subtitle != ''">
					<xsl:text>&lt;subTitle&gt;</xsl:text>
					<xsl:value-of select="subtitle"/>
					<xsl:text>&lt;/subTitle&gt;&#xa;</xsl:text>
				</xsl:if>
			</xsl:when>
			<xsl:when test="contains(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' - ')">
				<xsl:text>&lt;title&gt;</xsl:text>
				<xsl:value-of select="substring-before(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' - ')"/>
				<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
				<xsl:text>&lt;subTitle&gt;</xsl:text>
				<xsl:value-of select="substring-after(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' - ')"/>
				<xsl:text>&lt;/subTitle&gt;&#xa;</xsl:text>
			</xsl:when>
			<xsl:when test="contains(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' : ')">
				<xsl:text>&lt;title&gt;</xsl:text>
				<xsl:value-of select="substring-before(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' : ')"/>
				<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
				<xsl:text>&lt;subTitle&gt;</xsl:text>
				<xsl:value-of select="substring-after(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' : ')"/>
				<xsl:text>&lt;/subTitle&gt;&#xa;</xsl:text>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>&lt;title&gt;</xsl:text>
				<xsl:value-of select="./*[name() = $ti]"/>
				<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
			</xsl:otherwise>
		</xsl:choose>
		<xsl:text>&lt;/titleInfo&gt;&#xa;</xsl:text>

		<xsl:if
			test="
				$input != 'YARM' and (/Collection/DataSet[$DSnr]//*[local-name() = $Copu]
				or /Collection/DataSet[$DSnr]//*[local-name() = $Copr_po]
				or /Collection/DataSet[$DSnr]//*[local-name() = $Coil])">

			<xsl:variable name="Com1">
				<xsl:choose>
					<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $Copu]">
						<xsl:value-of select="concat('. ', /Collection/DataSet[$DSnr]//*[local-name() = $Copu])"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="''"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:variable name="Com2">
				<xsl:choose>
					<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $Copr_po]">
						<xsl:value-of select="concat('. ', /Collection/DataSet[$DSnr]//*[local-name() = $Copr_po])"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="''"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:variable name="Com3">
				<xsl:choose>
					<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $Coil]">
						<xsl:value-of select="concat('. ', /Collection/DataSet[$DSnr]//*[local-name() = $Coil])"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="''"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:variable name="Com4">
				<xsl:choose>
					<xsl:when test="/Collection/DataSet[$DSnr]//*[local-name() = $Cotr]">
						<xsl:value-of select="concat('. ', /Collection/DataSet[$DSnr]//*[local-name() = $Cotr])"/>
					</xsl:when>
					<xsl:otherwise>
						<xsl:value-of select="''"/>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:variable>

			<xsl:text>&lt;titleInfo type=&quot;alternative&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;title&gt;</xsl:text>
			<xsl:value-of select="concat(./*[name() = $ti], $Com1, $Com2, $Com3, $Com4)"/>
			<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/titleInfo&gt;&#xa;</xsl:text>

		</xsl:if>

		<xsl:if test="$input = 'YARM'">
			<xsl:for-each select="comments_on_publication | comments_on_preface_postface | comments_on_illustrations | comments_on_translation | comments_on_year">
				<xsl:text>&lt;note type=&quot;</xsl:text>
				<xsl:value-of select="name()"/>
				<xsl:text>&quot;&gt;</xsl:text>
				<xsl:value-of select="."/>
				<xsl:text>&lt;/note&gt;&#xa;</xsl:text>
			</xsl:for-each>
		</xsl:if>
	</xsl:template>

	<xsl:template name="showNodePersonal">
		<xsl:param name="aut"/>
		<xsl:param name="Code"/>
		<xsl:param name="Text"/>
		<xsl:param name="DSnr"/>
		<xsl:param name="nr"/>
		<xsl:choose>
			<xsl:when test="$aut = 'corporate' or $aut = 'Conference'">
				<xsl:if test="$aut = 'corporate'">
					<xsl:text>&lt;name type=&quot;corporate&quot;&gt;&#xa;</xsl:text>
				</xsl:if>
				<xsl:if test="$aut = 'conference'">
					<xsl:text>&lt;name type=&quot;corporate&quot;&gt;&#xa;</xsl:text>
				</xsl:if>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>&lt;name type=&quot;personal&quot;&gt;&#xa;</xsl:text>
			</xsl:otherwise>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="contains(/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]/text(), ', ') and $aut != 'corporate'">
				<xsl:text>&lt;namePart type=&quot;family&quot;&gt;</xsl:text>
				<xsl:value-of select="substring-before(/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]/text(), ', ')"/>
				<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>

				<xsl:choose>
					<xsl:when test="contains(substring-after(/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]/text(), ', '), ' ')">
						<xsl:call-template name="splitGiven">
							<xsl:with-param name="Text" select="substring-after(/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]/text(), ', ')"/>
						</xsl:call-template>
					</xsl:when>
					<xsl:otherwise>
						<xsl:text>&lt;namePart type=&quot;given&quot;&gt;</xsl:text>
						<xsl:value-of select="substring-after(/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]/text(), ', ')"/>
						<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
					</xsl:otherwise>
				</xsl:choose>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>&lt;namePart&gt;</xsl:text>
				<xsl:value-of select="/Collection/DataSet[$DSnr]//*[local-name() = $aut][$nr]"/>
				<xsl:text>&lt;/namePart&gt;</xsl:text>
			</xsl:otherwise>
		</xsl:choose>
		<xsl:choose>
			<xsl:when test="$aut != 'corporate' and $aut != 'conference'">
				<xsl:text>&lt;role&gt;&#xa;</xsl:text>
				<xsl:text>&lt;roleTerm authority=&quot;marcrelator&quot; type=&quot;code&quot;&gt;</xsl:text>
				<xsl:value-of select="$Code"/>
				<xsl:text>&lt;/roleTerm&gt;&#xa;</xsl:text>
				<xsl:text>&lt;roleTerm authority=&quot;marcrelator&quot; type=&quot;text&quot;&gt;</xsl:text>
				<xsl:value-of select="$Text"/>
				<xsl:text>&lt;/roleTerm&gt;&#xa;</xsl:text>
				<xsl:text>&lt;/role&gt;&#xa;</xsl:text>
				<xsl:text>&lt;/name&gt;&#xa;</xsl:text>
				<!--<p>Author: <xsl:value-of select = "/Collection/DataSet//*[local-name()=$aut][$nr]" /></p>-->
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>&#xa;&lt;/name&gt;&#xa;</xsl:text>
			</xsl:otherwise>
		</xsl:choose>

	</xsl:template>

	<xsl:template name="splitGiven">
		<xsl:param name="Text"/>
		<xsl:if test="string-length($Text)">
			<xsl:if test="not($Text = .)">
				<xsl:text>&lt;namePart type=&quot;given&quot;&gt;</xsl:text>
			</xsl:if>

			<xsl:value-of select="substring-before(concat($Text, ' '), ' ')"/>
			<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
			<xsl:call-template name="splitGiven">
				<xsl:with-param name="Text" select="substring-after($Text, ' ')"/>
			</xsl:call-template>
		</xsl:if>
	</xsl:template>


	<xsl:template name="showOriginInfo">
		<xsl:param name="cy"/>
		<xsl:param name="pb"/>
		<xsl:param name="py"/>
		<xsl:param name="et"/>
		<!--<xsl:param name = "la" />-->
		<xsl:text>&lt;originInfo&gt;&#xa;</xsl:text>
		<xsl:text>&lt;dateIssued&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $py]"/>
		<xsl:text>&lt;/dateIssued&gt;&#xa;</xsl:text>
		<xsl:if test="./*[name() = $pb] != ''">
			<xsl:text>&lt;publisher&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $pb]"/>
			<xsl:text>&lt;/publisher&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $cy] != ''">
			<xsl:text>&lt;place&gt;&#xa;</xsl:text>
			<xsl:text>&lt;placeTerm type=&quot;text&quot;&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $cy]"/>
			<xsl:text>&lt;/placeTerm&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/place&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $et] != ''">
			<xsl:text>&lt;edition&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $et]"/>
			<xsl:text>&lt;/edition&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:text>&lt;/originInfo&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeLA">
		<xsl:param name="la"/>
		<xsl:text>&lt;language&gt;&#xa;</xsl:text>
		<xsl:text>&lt;languageTerm type=&quot;text&quot;&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $la]/text()"/>
		<xsl:text>&lt;/languageTerm&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/language&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeC6">
		<xsl:param name="c6"/>
		<xsl:text>&lt;part&gt;&#xa;</xsl:text>
		<xsl:text>&lt;extent unit=&quot;page&quot;&gt;&lt;list&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $c6]"/>
		<xsl:text>&lt;/list&gt;&lt;/extent&gt;</xsl:text>
		<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeKW">
		<xsl:param name="kw"/>
		<xsl:param name="nr"/>
		<xsl:param name="nrDS"/>
		<xsl:text>&lt;subject&gt;&#xa;</xsl:text>
		<xsl:text>&lt;topic&gt;</xsl:text>
		<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $kw][$nr]"/>
		<xsl:text>&lt;/topic&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/subject&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeM3">
		<xsl:param name="m3"/>
		<xsl:param name="nr"/>
		<xsl:param name="nrDS"/>
		<xsl:text>&lt;genre&gt;</xsl:text>
		<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $m3][$nr]"/>
		<xsl:text>&lt;/genre&gt;&#xa;</xsl:text>

	</xsl:template>
	<xsl:template name="showNodeAB">
		<xsl:param name="ab"/>
		<xsl:text>&lt;abstract&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $ab]"/>
		<xsl:text>&lt;/abstract&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeN1">
		<xsl:param name="n1"/>
		<xsl:param name="nr"/>
		<xsl:param name="nrDS"/>
		<xsl:param name="nodeValue"/>
		<xsl:text>&lt;note&gt;</xsl:text>
		<xsl:choose>
			<xsl:when test="$nodeValue = ''">
				<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $n1][$nr]"/>
			</xsl:when>
			<xsl:otherwise>
				<xsl:value-of select="$nodeValue"/>
			</xsl:otherwise>
		</xsl:choose>
		<xsl:text>&lt;/note&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeID">
		<xsl:param name="id"/>
		<xsl:param name="nr"/>
		<xsl:param name="nrDS"/>
		<xsl:variable name="nameId" select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]/text()"> </xsl:variable>
		<xsl:variable name="typeId" select="/Collection/DataSet[$nrDS]//*[local-name() = 'identifier_type'][$nr]/text()"> </xsl:variable>
		<xsl:if test="$typeId != ''">
			<xsl:choose>
				<xsl:when test="contains($typeId, 'ac') or contains($typeId, 'AC')">
					<xsl:text>&lt;identifier type="AC"&gt;</xsl:text>
					<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]"/>
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:when>
			</xsl:choose>
		</xsl:if>
		<xsl:if test="not(/Collection/DataSet[$nrDS]//*[local-name() = 'identifier_type'][$nr])">
			<xsl:choose>
				<xsl:when test="contains($nameId, 'VD17')">
					<xsl:text>&lt;identifier type="AC"&gt;</xsl:text>
					<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]"/>
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="contains($nameId, 'VD17')">
					<xsl:text>&lt;identifier type="AC"&gt;</xsl:text>
					<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]"/>
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="contains($nameId, 'isbn') or contains($nameId, 'ISBN')  or contains($nameId, ' (inb.)')">
					<xsl:text>&lt;identifier type="ISBN"&gt;</xsl:text>
					<xsl:choose>
						<xsl:when test="contains($nameId, ' (inb.)')">
							<xsl:value-of select="substring-before(/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr],' ')"/>
							<!--<xsl:value-of select="substring-before(/Collection/DataSet[$DSnr]//*[local-name() = $ti][$nr]/text(), ' - ')"/>-->
						</xsl:when>
						<xsl:otherwise>
							<xsl:value-of select="substring-after(/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr],'ISBN ')"/>
							<!--<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]"/>-->		
						</xsl:otherwise>
					</xsl:choose>
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="contains($nameId, 'issn') or contains($nameId, 'ISSN')">
					<xsl:text>&lt;identifier type="ISSN"&gt;</xsl:text>
					<xsl:value-of select="substring-after(/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr],'ISSN ')"/>
<!--					<xsl:value-of select="/Collection/DataSet[$nrDS]//*[local-name() = $id][$nr]"/>-->
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:when>
				<xsl:otherwise>
					<xsl:text>&lt;identifier&gt;</xsl:text>
						<!--<xsl:value-of select = "/Collection/DataSet[$nrDS]//*[local-name()=$id][$nr]"/>-->
					<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:if>

	</xsl:template>

	<xsl:template name="showNodeTypedIdentifier">
		<xsl:param name="tag"/>
		<xsl:param name="type"/>
		<xsl:param name="nr"/>
		<xsl:param name="nrDS"/>
		<xsl:variable name="value" select="normalize-space(/Collection/DataSet[$nrDS]//*[local-name() = $tag][$nr])"/>
		<xsl:if test="$value != ''">
			<xsl:text>&lt;identifier type="</xsl:text>
			<xsl:value-of select="$type"/>
			<xsl:text>"&gt;</xsl:text>
			<xsl:value-of select="$value"/>
			<xsl:text>&lt;/identifier&gt;&#xa;</xsl:text>
		</xsl:if>
	</xsl:template>

	<xsl:template name="showNodeLocation">
		<xsl:param name="av"/>
		<xsl:param name="c1"/>
		<xsl:param name="ur"/>
		<xsl:param name="usr"/>
		<xsl:text>&lt;location&gt;&#xa;</xsl:text>

		<xsl:if test="./*[name() = $av] != ''">
			<xsl:text>&lt;physicalLocation&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $av]"/>
			<xsl:text>&lt;/physicalLocation&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $c1] != ''">
			<xsl:text>&lt;shelfLocator&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $c1]"/>
			<xsl:text>&lt;/shelfLocator&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:for-each select="./*[name() = $ur][text() != '']">
			<xsl:text>&lt;url access=&quot;object in context&quot;&gt;</xsl:text>
			<xsl:value-of select="."/>
			<xsl:text>&lt;/url&gt;&#xa;</xsl:text>
		</xsl:for-each>
		<xsl:if test="./*[name() = $av2] != ''">
			<xsl:text>&lt;sourceLibrary&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $av2]"/>
			<xsl:text>&lt;/sourceLibrary&gt;&#xa;</xsl:text>
		</xsl:if>

		<xsl:text>&lt;/location&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showNodeC2">
		<xsl:param name="c2"/>
		<xsl:param name="usr"/>
		<!--Todo : maybe this choose is not necesarry-->
		<xsl:choose>
			<xsl:when test="$usr = 'PhaidraUploader'">
				<xsl:text>&lt;accessCondition type=&quot;use and reproduction&quot;&gt;</xsl:text>
				<xsl:value-of select="./*[name() = $c2]"/>
				<xsl:text>&lt;/accessCondition&gt;&#xa;</xsl:text>
			</xsl:when>
			<xsl:otherwise>
				<xsl:text>&lt;accessCondition type=&quot;use and reproduction&quot;&gt;</xsl:text>
				<xsl:value-of select="./*[name() = $c2]"/>
				<xsl:text>&lt;/accessCondition&gt;&#xa;</xsl:text>
			</xsl:otherwise>
		</xsl:choose>


	</xsl:template>

	<xsl:template name="showNodeU2">
		<xsl:param name="u2"/>
		<xsl:text>&lt;physicalDescription&gt;&#xa;</xsl:text>
		<xsl:text>&lt;extent&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $u2]"/>
		<xsl:text>&lt;/extent&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/physicalDescription&gt;&#xa;</xsl:text>
	</xsl:template>


	<xsl:template name="showRelatedItem">
		<!--<xsl:param name = "u2" />-->
		<!--<xsl:param name = "c41" />
		<xsl:param name = "c42" />
		<xsl:text>&lt;relatedItem&gt;&#xa;</xsl:text>
		<xsl:if test="./*[name()=$c41] !=''">
			<xsl:text>&lt;name type=&quot;corporate&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;namePart&gt;</xsl:text>
			<xsl:value-of select = "./*[name()=$c41]"/>
			<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/name&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name()=$c42] !=''">
			<xsl:text>&lt;name type=&quot;conference&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;namePart&gt;</xsl:text>
			<xsl:value-of select = "./*[name()=$c42]"/>
			<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/name&gt;&#xa;</xsl:text>
		</xsl:if>-->
		<!--<xsl:text>&lt;physicalDescription&gt;&#xa;</xsl:text>
			<xsl:text>&lt;extent&gt;</xsl:text>
			<xsl:value-of select = "./*[name()=$u2]"/>
			<xsl:text>&lt;/extent&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/physicalDescription&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/relatedItem&gt;&#xa;</xsl:text>-->
	</xsl:template>


	<xsl:template name="showRelatedotherVersion">
		<xsl:param name="op"/>
		<xsl:param name="c3"/>
		<xsl:param name="la2"/>
		<!--<xsl:param name = "la" />-->
		<xsl:text>&lt;relatedItem displayLabel=&quot;Translation of&quot; type=&quot;otherVersion&quot;&gt;&#xa;</xsl:text>
		<xsl:if test="normalize-space(./*[name() = $op]) != ''">
		<xsl:text>&lt;titleInfo&gt;&#xa;</xsl:text>
		<xsl:text>&lt;title&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $op]"/>
		<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/titleInfo&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $la2] != ''">
			<xsl:text>&lt;language&gt;&#xa;</xsl:text>
			<xsl:text>&lt;languageTerm type = &quot;text&quot;&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $la2]"/>
			<xsl:text>&lt;/languageTerm&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/language&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="normalize-space(./*[name() = $c3]) != '' or normalize-space(./*[name() = $c5]) != '' or normalize-space(./*[name() = $cy1]) != ''">
		<xsl:text>&lt;originInfo&gt;&#xa;</xsl:text>
		<xsl:if test="normalize-space(./*[name() = $c3]) != ''">
		<xsl:text>&lt;dateIssued&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $c3]"/>
		<xsl:text>&lt;/dateIssued&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="normalize-space(./*[name() = $c5]) != ''">
		<xsl:text>&lt;publisher&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $c5]"/>
		<xsl:text>&lt;/publisher&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="normalize-space(./*[name() = $cy1]) != ''">
		<xsl:text>&lt;place&gt;</xsl:text>
		<xsl:text>&lt;placeTerm type=&quot;text&quot;&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $cy1]"/>
		<xsl:text>&lt;/placeTerm&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/place&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:text>&lt;/originInfo&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:text>&lt;/relatedItem&gt;&#xa;</xsl:text>
	</xsl:template>

	<xsl:template name="showRelatedHost">

		<xsl:param name="c41"/>
		<xsl:param name="c42"/>
		<xsl:param name="vl"/>
		<xsl:param name="is"/>
		<xsl:param name="c6"/>
		<xsl:param name="jo"/>
		<xsl:param name="c3"/>
		<xsl:param name="py"/>
		<xsl:param name="et"/>

		<!--		<xsl:variable
			name="container"
			select="./*[name()=$jo]">
		</xsl:variable>-->

		<xsl:text>&lt;relatedItem type=&quot;host&quot;&gt;&#xa;</xsl:text>
		<xsl:text>&lt;titleInfo&gt;&#xa;</xsl:text>
		<xsl:text>&lt;title&gt;</xsl:text>

		<!--		<xsl:if test="contains($container,'&amp;')">
			<xsl:value-of select="substring-before($container,'&amp;')"/>
				<![CDATA[&amp;]]>
			<xsl:value-of select="substring-after($container,'&amp;')"/>
		</xsl:if>-->
		<xsl:value-of select="./*[name() = $jo]"/>
		<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/titleInfo&gt;&#xa;</xsl:text>

		<xsl:text>&lt;originInfo&gt;&#xa;</xsl:text>
		<xsl:text>&lt;dateIssued&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $py]"/>
		<xsl:text>&lt;/dateIssued&gt;&#xa;</xsl:text>
		<xsl:if test="./*[name() = $et] != ''">
			<xsl:text>&lt;edition&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $et]"/>
			<xsl:text>&lt;/edition&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $pb] != ''">
			<xsl:text>&lt;publisher&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $pb]"/>
			<xsl:text>&lt;/publisher&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $cy] != ''">
			<xsl:text>&lt;place&gt;&#xa;</xsl:text>
			<xsl:text>&lt;placeTerm type=&quot;text&quot;&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $cy]"/>
			<xsl:text>&lt;/placeTerm&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/place&gt;&#xa;</xsl:text>
		</xsl:if>

		<xsl:if test="./*[name() = $c4] != ''">
			<xsl:text>&lt;note type = &quot;Title issue&quot;&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $c4]"/>
			<xsl:text>&lt;/note&gt;&#xa;</xsl:text>
		</xsl:if>

		<xsl:text>&lt;/originInfo&gt;&#xa;</xsl:text>

		<xsl:if test="normalize-space(./*[name() = $vl]) != '' and normalize-space(./*[name() = $vl]) != '---'">
			<xsl:text>&lt;part&gt;&#xa;</xsl:text>
			<xsl:text>&lt;detail type=&quot;volume&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;number&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $vl]"/>
			<xsl:text>&lt;/number&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/detail&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="normalize-space(./*[name() = $is]) != '' and normalize-space(./*[name() = $is]) != '---'">
			<xsl:text>&lt;part&gt;&#xa;</xsl:text>
			<xsl:text>&lt;detail type=&quot;number&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;number&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $is]"/>
			<xsl:text>&lt;/number&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/detail&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:if test="./*[name() = $c6] != ''">
			<xsl:text>&lt;part&gt;&#xa;</xsl:text>
			<xsl:text>&lt;extent unit=&quot;page&quot;&gt;&lt;list&gt;</xsl:text>
			<xsl:value-of select="./*[name() = $c6]"/>
			<xsl:text>&lt;/list&gt;&lt;/extent&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
		</xsl:if>
		<xsl:text>&lt;/relatedItem&gt;&#xa;</xsl:text>
	</xsl:template>


	<xsl:template name="showRelatedSeries">
		<xsl:param name="c8"/>
		<xsl:param name="c0"/>

		<xsl:text>&lt;relatedItem type=&quot;series&quot;&gt;&#xa;</xsl:text>
		<!--We don't use series_editor at the moment-->

		<!--<xsl:if test="./*[name()=$xx] !=''">
			<xsl:text>&lt;name type=&quot;personal&quot;&gt;&#xa;</xsl:text>
			<xsl:choose>
				<xsl:when test="contains(/Collection/DataSet//*[local-name()=$xx]/text(),', ')">
					<xsl:text>&lt;namePart type=&quot;family&quot;&gt;</xsl:text>
					<xsl:value-of select ="substring-before(/Collection/DataSet//*[local-name()=$xx]/text(),', ')"/>
					<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
					<xsl:text>&lt;namePart type=&quot;given&quot;&gt;</xsl:text>
					<xsl:value-of select ="substring-after(/Collection/DataSet//*[local-name()=$xx]/text(),', ')"/>
					<xsl:text>&lt;/namePart&gt;&#xa;</xsl:text>
				</xsl:when>
				<xsl:otherwise>
					<xsl:text>&lt;namePart&gt;</xsl:text>
					<xsl:value-of select="/Collection/DataSet//*[local-name()=$xx]"/>
					<xsl:text>&lt;/namePart&gt;</xsl:text>
				</xsl:otherwise>
			</xsl:choose>
			<xsl:text>&lt;role&gt;&#xa;</xsl:text>
			<xsl:text>&lt;roleTerm authority=&quot;marcrelator&quot; type=&quot;code&quot;&gt;edt&lt;/roleTerm&gt;&#xa;</xsl:text>
			<xsl:text>&lt;roleTerm authority=&quot;marcrelator&quot; type=&quot;text&quot;&gt;editor&lt;/roleTerm&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/role&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/name&gt;&#xa;</xsl:text>-->

		<xsl:text>&lt;titleInfo&gt;&#xa;</xsl:text>
		<xsl:text>&lt;title&gt;</xsl:text>
		<xsl:value-of select="./*[name() = $c8]"/>
		<xsl:text>&lt;/title&gt;&#xa;</xsl:text>
		<xsl:text>&lt;/titleInfo&gt;&#xa;</xsl:text>

		<xsl:if test="normalize-space(./*[name() = $c0]) != '' and normalize-space(./*[name() = $c0]) != '---'">
			<xsl:text>&lt;part&gt;&#xa;</xsl:text>
			<xsl:text>&lt;detail type=&quot;volume&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;number&gt;&#xa;</xsl:text>
			<xsl:value-of select="./*[name() = $c0]"/>
			<xsl:text>&lt;/number&gt;</xsl:text>
			<xsl:text>&lt;/detail&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
		</xsl:if>

		<!--We don't use series_issue at the moment!-->
		<!--
		<xsl:if test="./*[name()=$xx] !=''">
			<xsl:text>&lt;part&gt;&#xa;</xsl:text>
			<xsl:text>&lt;detail type=&quot;number&quot;&gt;&#xa;</xsl:text>
			<xsl:text>&lt;number&gt;&#xa;</xsl:text>
			<xsl:value-of select = "./*[name()=$xx]" />
			<xsl:text>&lt;/number&gt; &lt;caption&gt;no.&lt;/caption&gt;</xsl:text>
			<xsl:text>&lt;/detail&gt;&#xa;</xsl:text>
			<xsl:text>&lt;/part&gt;&#xa;</xsl:text>
		</xsl:if>
		-->
		<xsl:text>&lt;/relatedItem&gt;&#xa;</xsl:text>
	</xsl:template>

</xsl:stylesheet>
