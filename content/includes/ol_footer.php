<!--shared footer-->
</div>
<?php 
if($contentBlocks){print @$contentBlocks['body-close']['text'];} 
if($pgMetaData){print $pgMetaData['include_body_close'];}
print accessData('includes-overlay-js-foot-variable'); 
?>
</body>
</html>
