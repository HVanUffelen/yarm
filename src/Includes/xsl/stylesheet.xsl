<?xml version="1.0"?>
<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="xml" indent="yes" omit-xml-declaration="yes"/>

	<xsl:template match="mods:titleInfo[@type = 'alternative']">
		<xsl:variable name="roleTerm" select='"mods:role/mods:roleTerm[@type=&apos;text&apos;]"'> </xsl:variable>
		<xsl:value-of select="$roleTerm"/>
		<titleInfo type="alternative">

			<title>

				<xsl:value-of select="*"/>

			</title>

		</titleInfo>

	</xsl:template>
	<xsl:template match="mods:titleInfo">
		<titleInfo>
			<title>
				<xsl:value-of select="*"/>
			</title>
		</titleInfo>
	</xsl:template>




	<xsl:template match="mods:name[@type = 'personal']">

		<name type="personal">
			<xsl:for-each select="mods:namePart">

				<xsl:if test="@type = 'family'">
					<namePart type="family">
						<xsl:value-of select="."/>
					</namePart>
				</xsl:if>
				<xsl:if test="@type = 'given'">
					<namePart type="given">
						<xsl:value-of select="."/>
					</namePart>
				</xsl:if>

			</xsl:for-each>
			<xsl:for-each select="mods:role">
				<role>
					<roleTerm authority="marcrelator" type="text">
						<xsl:value-of select="mods:roleTerm"/>
					</roleTerm>
				</role>
			</xsl:for-each>
		</name>


	</xsl:template>


	<xsl:template match="mods:originInfo">
		<originInfo>

			<dateCreated>
				<xsl:value-of select="mods:dateCreated"/>
			</dateCreated>
			<publisher>
				<xsl:value-of select="mods:publisher"/>
			</publisher>
			<place>
				<placeTerm>
					<xsl:value-of select="mods:place"/>
				</placeTerm>
			</place>
			<edition>
				<xsl:value-of select="mods:edition"/>
			</edition>
		</originInfo>
	</xsl:template>

	<xsl:template match="mods:language">
		<language>
			<languageTerm type="text">
				<xsl:value-of select="mods:languageTerm"/>
			</languageTerm>
		</language>
	</xsl:template>

	<xsl:template match="mods:abstract">
		<abstract>
			<xsl:value-of select="."/>
		</abstract>
	</xsl:template>

	<xsl:template match="mods:subject">

		<subject>
			<topic>
				<xsl:value-of select="mods:topic"/>
			</topic>
		</subject>
	</xsl:template>
	<xsl:template match="mods:note">



		<note>
			<xsl:value-of select="."/>

		</note>



	</xsl:template>
	<xsl:template match="mods:typeOfResource">
		<typeOfResource>
			<xsl:value-of select="."/>
		</typeOfResource>
	</xsl:template>

	<xsl:template match="mods:location">
		<location>
			<physicalLocation>
				<xsl:value-of select="mods:physicalLocation"/>
			</physicalLocation>
			<shelfLocator>
				<xsl:value-of select="mods:shelfLocator"/>
			</shelfLocator>
		</location>
	</xsl:template>
	<xsl:template match="mods:identifier[@type = 'doi']">
		<identifier type="doi">
			<xsl:value-of select="."/>
		</identifier>
	</xsl:template>
	<xsl:template match="mods:identifier[@type = 'citekey']">
		<identifier type="citekey">
			<xsl:value-of select="."/>
		</identifier>
	</xsl:template>
	<xsl:template match="mods:accessCondition">
		<accessCondition type="use and reproduction">
			<xsl:value-of select="."/>
		</accessCondition>
	</xsl:template>
	<xsl:template match="mods:relatedItem[@type = 'otherVersion']">
		<relatedItem displayLabel="Translation" type="otherVersion">
			<xsl:for-each select="mods:name">
				<name type="personal">
					<namePart type="family">
						<xsl:value-of select="mods:namePart[@type = 'family']"/>
					</namePart>
					<namePart type="given">
						<xsl:value-of select="mods:namePart[@type = 'given']"/>
					</namePart>
					<xsl:for-each select="mods:role">
						<role>
							<roleTerm authority="marcrelator" type="text">
								<xsl:value-of select="mods:roleTerm"/>
							</roleTerm>
						</role>
					</xsl:for-each>
				</name>
			</xsl:for-each>
			<xsl:for-each select="mods:titleInfo">
				<titleInfo>
					<title>
						<xsl:value-of select="mods:title"/>
					</title>
				</titleInfo>
			</xsl:for-each>
			<xsl:for-each select="mods:originInfo">
				<originInfo>
					<dateIssued>
						<xsl:value-of select="mods:dateIssued"/>
					</dateIssued>
				</originInfo>
			</xsl:for-each>
		</relatedItem>
	</xsl:template>

	<xsl:template match="mods:relatedItem[@type = 'host']">
		<relatedItem type="host">



			<name type="corporate">

				<xsl:choose>
					<!-- 1/04 fix -->
					<xsl:when test="mods:name[@type = 'corporate']/mods:namePart[@type = 'family']">

						<namePart type="family">
							<xsl:value-of select="mods:namePart[@type = 'family']"/>
						</namePart>
						<namePart type="given">
							<xsl:value-of select="mods:namePart[@type = 'given']"/>
						</namePart>
					</xsl:when>
					<xsl:otherwise>
						<namePart>
							<xsl:value-of select="mods:name[@type = 'corporate']/mods:namePart"/>
						</namePart>
					</xsl:otherwise>
				</xsl:choose>



			</name>


			<name type="conference">
				<xsl:choose>
					<!-- 1/04 fix -->
					<xsl:when test="mods:name[@type = 'conference']/mods:namePart[@type = 'family']">

						<namePart type="family">
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'family']"/>
						</namePart>
						<namePart type="given">
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'given']"/>
						</namePart>

					</xsl:when>
					<xsl:otherwise>
						<namePart>
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart"/>
						</namePart>
					</xsl:otherwise>
				</xsl:choose>
			</name>



			<titleInfo>
				<title>
					<xsl:value-of select="mods:titleInfo/mods:title"/>
				</title>
			</titleInfo>
			<titleInfo type="abbreviated">
				<title>
					<xsl:value-of select="mods:titleInfo[@type = 'abbreviated']/mods:title"/>
				</title>
			</titleInfo>

			<originInfo>
				<dateIssued>
					<xsl:value-of select="mods:originInfo/mods:dateIssued"/>
				</dateIssued>
				<publisher>
					<xsl:value-of select="mods:originInfo/mods:publisher"/>
				</publisher>
				<edition>
					<xsl:value-of select="mods:originInfo/mods:edition"/>
				</edition>
			</originInfo>
			<part>
				<detail type="volume">
					<number>
						<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:number"/>
					</number>
					<caption>
						<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:caption"/>
					</caption>
				</detail>
			</part>
			<part>
				<detail type="number">
					<number>
						<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:number"/>
					</number>
					<caption>
						<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:caption"/>
					</caption>
				</detail>
			</part>
			<part>
				<extent unit="page">
					<start>
						<xsl:value-of select="mods:part/mods:extent/mods:start"/>
					</start>
					<end>
						<xsl:value-of select="mods:part/mods:extent/mods:end"/>
					</end>
				</extent>
			</part>
			<genre>
				<xsl:value-of select="mods:genre"/>
			</genre>
			<identifier type="isbn">
				<xsl:value-of select="mods:identifier[@type = 'isbn']"/>
			</identifier>
			<identifier type="issn">
				<xsl:value-of select="mods:identifier[@type = 'issn']"/>
			</identifier>
		</relatedItem>
	</xsl:template>
	<xsl:template match="mods:relatedItem">
		<relatedItem>



			<name type="corporate">

				<xsl:choose>
					<!-- 1/04 fix -->
					<xsl:when test="mods:name[@type = 'corporate']/mods:namePart[@type = 'family']">

						<namePart type="family">
							<xsl:value-of select="mods:namePart[@type = 'family']"/>
						</namePart>
						<namePart type="given">
							<xsl:value-of select="mods:namePart[@type = 'given']"/>
						</namePart>
					</xsl:when>
					<xsl:otherwise>
						<namePart>
							<xsl:value-of select="mods:name[@type = 'corporate']/mods:namePart"/>
						</namePart>
					</xsl:otherwise>
				</xsl:choose>



			</name>


			<name type="conference">
				<xsl:choose>
					<!-- 1/04 fix -->
					<xsl:when test="mods:name[@type = 'conference']/mods:namePart[@type = 'family']">

						<namePart type="family">
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'family']"/>
						</namePart>
						<namePart type="given">
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart[@type = 'given']"/>
						</namePart>

					</xsl:when>
					<xsl:otherwise>
						<namePart>
							<xsl:value-of select="mods:name[@type = 'conference']/mods:namePart"/>
						</namePart>
					</xsl:otherwise>
				</xsl:choose>
			</name>






			<genre>
				<xsl:value-of select="mods:genre"/>
			</genre>
			<xsl:for-each select="mods:physicalDescription">
				<physicalDescription>
					<extent>
						<xsl:value-of select="mods:physicalDescription/mods:extent"/>
					</extent>
				</physicalDescription>
			</xsl:for-each>

			<identifier type="isbn">
				<xsl:value-of select="mods:identifier[@type = 'isbn']"/>
			</identifier>
			<identifier type="issn">
				<xsl:value-of select="mods:identifier[@type = 'issn']"/>
			</identifier>
		</relatedItem>
	</xsl:template>
	<xsl:template match="mods:relatedItem[@type = 'series']">

		<relatedItem type="series">
			<name type="personal">
				<xsl:for-each select="mods:name/mods:namePart">

					<xsl:if test="@type = 'family'">
						<namePart type="family">
							<xsl:value-of select="."/>
						</namePart>
					</xsl:if>
					<xsl:if test="@type = 'given'">
						<namePart type="given">
							<xsl:value-of select="."/>
						</namePart>
					</xsl:if>

				</xsl:for-each>
				<xsl:for-each select="mods:role">
					<role>
						<roleTerm authority="marcrelator" type="text">
							<xsl:value-of select="mods:roleTerm"/>
						</roleTerm>
					</role>
				</xsl:for-each>
			</name>
			<titleInfo>
				<title>
					<xsl:value-of select="mods:titleInfo/mods:title"/>
				</title>
			</titleInfo>
			<titleInfo type="abbreviated">
				<title>
					<xsl:value-of select="mods:titleInfo[@type = 'abbreviated']/mods:title"/>
				</title>
			</titleInfo>
			<part>
				<detail type="volume">
					<number>
						<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:number"/>
					</number>
					<caption>
						<xsl:value-of select="mods:part/mods:detail[@type = 'volume']/mods:caption"/>
					</caption>
				</detail>
			</part>
			<part>
				<detail type="number">
					<number>
						<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:number"/>
					</number>
					<caption>
						<xsl:value-of select="mods:part/mods:detail[@type = 'number']/mods:caption"/>
					</caption>
				</detail>
			</part>
		</relatedItem>

	</xsl:template>










</xsl:stylesheet>
