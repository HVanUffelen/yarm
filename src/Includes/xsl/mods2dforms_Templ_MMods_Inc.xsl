<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>

	<xsl:template match="mods:mods">

		<xsl:choose>
			<xsl:when test="mods:typeOfResource">
				<xsl:apply-templates select="mods:typeOfResource"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'aut'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'aut']">
					<xsl:with-param name="aut" select="$aut"/>
					<xsl:with-param name="Code" select="'aut'"/>
					<xsl:with-param name="Text" select="'author'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'trl'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'trl']">
					<xsl:with-param name="aut" select="$trl"/>
					<xsl:with-param name="Code" select="'trl'"/>
					<xsl:with-param name="Text" select="'translator'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'edt'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'edt']">
					<xsl:with-param name="aut" select="$edt"/>
					<xsl:with-param name="Code" select="'edt'"/>
					<xsl:with-param name="Text" select="'editor'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'pro'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'pro']">
					<xsl:with-param name="aut" select="$pro"/>
					<xsl:with-param name="Code" select="'pro'"/>
					<xsl:with-param name="Text" select="'producer'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'act'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'act']">
					<xsl:with-param name="aut" select="$act"/>
					<xsl:with-param name="Code" select="'act'"/>
					<xsl:with-param name="Text" select="'actor'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'aus'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'aus']">
					<xsl:with-param name="aut" select="$aus"/>
					<xsl:with-param name="Code" select="'aus'"/>
					<xsl:with-param name="Text" select="'txtwriter'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'cmp'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'cmp']">
					<xsl:with-param name="aut" select="$cmp"/>
					<xsl:with-param name="Code" select="'cmp'"/>
					<xsl:with-param name="Text" select="'composer'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'chr'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'chr']">
					<xsl:with-param name="aut" select="$chr"/>
					<xsl:with-param name="Code" select="'chr'"/>
					<xsl:with-param name="Text" select="'choreographer'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'dir'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'dir']">
					<xsl:with-param name="aut" select="$dir"/>
					<xsl:with-param name="Code" select="'dir'"/>
					<xsl:with-param name="Text" select="'director'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'ill'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'ill']">
					<xsl:with-param name="aut" select="$ill"/>
					<xsl:with-param name="Code" select="'ill'"/>
					<xsl:with-param name="Text" select="'illustrator'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'art'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'art']">
					<xsl:with-param name="aut" select="$art"/>
					<xsl:with-param name="Code" select="'art'"/>
					<xsl:with-param name="Text" select="'artist'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'aui'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'aui']">
					<xsl:with-param name="aut" select="$aui"/>
					<xsl:with-param name="Code" select="'aui'"/>
					<xsl:with-param name="Text" select="'Author of preface/postface'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'wpr'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'wpr']">
					<xsl:with-param name="aut" select="$wpr"/>
					<xsl:with-param name="Code" select="'wpr'"/>
					<xsl:with-param name="Text" select="'Author of preface/postface'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'win'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'win']">
					<xsl:with-param name="aut" select="$win"/>
					<xsl:with-param name="Code" select="'win'"/>
					<xsl:with-param name="Text" select="'Author of preface/postface'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'ctb'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'ctb']">
					<xsl:with-param name="aut" select="$ctb"/>
					<xsl:with-param name="Code" select="'ctb'"/>
					<xsl:with-param name="Text" select="'Contributor'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'wst'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'wst']">
					<xsl:with-param name="aut" select="$ctb"/>
					<xsl:with-param name="Code" select="'wst'"/>
					<xsl:with-param name="Text" select="'Contributor'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:name/mods:role/mods:roleTerm[@type = 'code'] = 'oth'">
				<xsl:apply-templates select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'oth']">
					<xsl:with-param name="aut" select="$oth"/>
					<xsl:with-param name="Code" select="'oth'"/>
					<xsl:with-param name="Text" select="'Contributor'"/>
				</xsl:apply-templates>
			</xsl:when>
		</xsl:choose>
		

		<xsl:for-each select="mods:name[mods:role/mods:roleTerm[@type = 'code'] = 'lbt' or mods:role/mods:roleTerm[@type = 'code'] = 'lyr']">
			<xsl:apply-templates select=".">
				<xsl:with-param name="aut" select="$aus"/>
				<xsl:with-param name="Code" select="mods:role/mods:roleTerm[@type = 'code'][. = 'lbt' or . = 'lyr'][1]"/>
				<xsl:with-param name="Text" select="'Text writer'"/>
			</xsl:apply-templates>
		</xsl:for-each>

		<xsl:if test="mods:name[@type = 'corporate']/mods:namePart">
			<xsl:if test="$c41 != 'Skip'">
				<xsl:value-of select="concat($c41, mods:name[@type = 'corporate']/mods:namePart, $end)"/>
			</xsl:if>
		</xsl:if>

		<xsl:if test="mods:name[@type = 'conference']/mods:namePart">
			<xsl:if test="$c42 != 'Skip'">
				<xsl:value-of select="concat($c42, mods:name[@type = 'conference']/mods:namePart, $end)"/>
			</xsl:if>
		</xsl:if>

		<xsl:choose>
			<xsl:when test="mods:titleInfo">
				<xsl:apply-templates select="mods:titleInfo"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:originInfo">
				<xsl:choose>
						<xsl:when test="mods:originInfo/mods:dateCreated or mods:originInfo/mods:dateIssued or mods:originInfo/mods:dateOther or mods:originInfo/mods:publisher or mods:originInfo/mods:place">
						<xsl:apply-templates select="mods:originInfo"/>
					</xsl:when>
				</xsl:choose>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:language">
				<xsl:apply-templates select="mods:language"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:abstract">
				<xsl:apply-templates select="mods:abstract"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:subject">
				<xsl:apply-templates select="mods:subject"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:relatedItem/mods:originInfo/mods:note[@type = 'Title issue']">
				<xsl:if test="$c4 != 'Skip'">
					<xsl:value-of select="concat($c4, mods:relatedItem/mods:originInfo/mods:note[@type = 'Title issue'], $end)"/>
				</xsl:if>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:note[not(@type = 'Title issue')]">
				<xsl:apply-templates select="mods:note[not(@type = 'Title issue')]"/>
				<xsl:if test="$output = 'YARM'">
					<xsl:value-of select="$end"/>
				</xsl:if>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:tableOfContents">
				<xsl:apply-templates select="mods:tableOfContents"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:location">
				<xsl:apply-templates select="mods:location"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:accessCondition">
				<xsl:apply-templates select="mods:accessCondition"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:genre">
				<xsl:apply-templates select="mods:genre"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:part/mods:extent[@unit = 'page']">
				<xsl:apply-templates select="mods:part"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:identifier">
				<xsl:apply-templates select="mods:identifier"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:physicalDescription">
				<xsl:apply-templates select="mods:physicalDescription"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:relatedItem[@type = 'otherVersion']">
				<xsl:apply-templates select="mods:relatedItem[@type = 'otherVersion']"/>
			</xsl:when>
		</xsl:choose>
		
		<xsl:choose>
			<xsl:when test="mods:relatedItem[@type = 'constituent']">
				<xsl:apply-templates select="mods:relatedItem[@type = 'constituent']"/>
			</xsl:when>
		</xsl:choose>

		<xsl:choose>
			<xsl:when test="mods:relatedItem[not(@*)]">
				<xsl:apply-templates select="mods:relatedItem[not(@*)]"/>
			</xsl:when>
		</xsl:choose>


		<xsl:choose>
			<xsl:when test="mods:relatedItem[@type = 'series']">
				<xsl:apply-templates select="mods:relatedItem[@type = 'series']"/>
			</xsl:when>
		</xsl:choose>


		<xsl:choose>
			<xsl:when test="mods:relatedItem[@type = 'host']">
				<xsl:apply-templates select="mods:relatedItem[@type = 'host']"/>
			</xsl:when>
		</xsl:choose>

		<xsl:if test="$output != 'CSV'">
			<xsl:choose>
				<xsl:when test="$output = 'RIS'">
					<xsl:text>&#xa;ER  -&#xa;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="$output = 'ENW'">
					<xsl:text>&#xa;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="$output = 'ISI'">
					<xsl:text>&#xa;ER&#xa;&#xa;</xsl:text>
				</xsl:when>
				<xsl:when test="$output = 'BTX'">
					<xsl:text>}&#xa;</xsl:text>
				</xsl:when>
			</xsl:choose>
		</xsl:if>
	</xsl:template>

</xsl:stylesheet>
